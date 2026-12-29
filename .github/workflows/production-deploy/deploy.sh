#!/usr/bin/env bash
set -Eeuo pipefail
trap 'status=$?; printf "Deployment failed at line %s (exit %s).\n" "$LINENO" "$status" >&2; exit "$status"' ERR
mode="${1:-deploy}"
case "$mode" in
  preflight|deploy) ;;
  *) echo "Usage: $0 [preflight|deploy]" >&2; exit 2 ;;
esac

: "${EC2_HOST:?EC2_HOST secret is required}"
: "${EC2_SSH_KEY:?EC2_SSH_KEY secret is required}"
: "${EC2_KNOWN_HOSTS:?EC2_KNOWN_HOSTS secret is required}"
: "${IMAGE_TAG:?IMAGE_TAG is required}"

mkdir -p ~/.ssh
printf '%s\n' "$EC2_SSH_KEY" > ~/.ssh/key
chmod 600 ~/.ssh/key
printf '%s\n' "$EC2_KNOWN_HOSTS" > ~/.ssh/known_hosts

ssh -i ~/.ssh/key -o BatchMode=yes -o ConnectTimeout=20 \
  "ubuntu@${EC2_HOST}" "IMAGE='${IMAGE_TAG}' MODE='${mode}' bash -s" <<'EOF'
set -eu

if [ ! -f /home/ubuntu/app.env ]; then
  echo "Required file /home/ubuntu/app.env is missing on EC2." >&2
  exit 1
fi

if [ ! -r /home/ubuntu/app.env ]; then
  echo "ubuntu cannot read /home/ubuntu/app.env; grant the deploy user read access." >&2
  exit 1
fi

docker_use_sudo=0
if ! command docker info >/dev/null 2>&1; then
  if sudo -n docker info >/dev/null 2>&1; then
    docker_use_sudo=1
  else
    echo "Cannot access Docker. Confirm the daemon is running and grant ubuntu Docker-group access or passwordless sudo for docker." >&2
    exit 1
  fi
fi

docker_cmd() {
  if [ "$docker_use_sudo" -eq 1 ]; then
    sudo -n docker "$@"
  else
    command docker "$@"
  fi
}

if ! docker_cmd network inspect appnet >/dev/null 2>&1; then
  echo "Docker network appnet is missing or unavailable." >&2
  exit 1
fi

if docker_cmd inspect laravel-app-previous >/dev/null 2>&1; then
  echo "Found a previous rollback container; resolve it before deploying." >&2
  exit 1
fi

if [ "$MODE" = preflight ]; then
  echo "Production host preflight passed."
  exit 0
fi

docker_cmd pull "$IMAGE"
docker_cmd run --rm --user www-data --network appnet \
  --env-file /home/ubuntu/app.env \
  -v appdata:/var/www/html/storage/app \
  "$IMAGE" php artisan migrate --force
docker_cmd run --rm --user www-data --network appnet \
  --env-file /home/ubuntu/app.env \
  -v appdata:/var/www/html/storage/app \
  "$IMAGE" php artisan db:seed --class='Database\Seeders\RbacSeeder' --force

previous=0
old_stopped=0
new_container=0
deployed=0
rollback() {
  status=$?
  trap - EXIT
  if [ "$deployed" -eq 0 ]; then
    if [ "$new_container" -eq 1 ]; then
      docker_cmd rm -f laravel-app >/dev/null 2>&1 || true
    fi
    if [ "$previous" -eq 1 ]; then
      docker_cmd rename laravel-app-previous laravel-app
      docker_cmd start laravel-app
    elif [ "$old_stopped" -eq 1 ]; then
      docker_cmd start laravel-app
    fi
  fi
  exit "$status"
}
trap rollback EXIT

if docker_cmd inspect laravel-app >/dev/null 2>&1; then
  docker_cmd stop laravel-app
  old_stopped=1
  docker_cmd rename laravel-app laravel-app-previous
  previous=1
fi

new_container=1
docker_cmd run -d --name laravel-app --network appnet --restart unless-stopped \
  -p 80:80 --env-file /home/ubuntu/app.env \
  -v appdata:/var/www/html/storage/app "$IMAGE"

healthy=0
for attempt in $(seq 1 30); do
  if docker_cmd exec laravel-app php -r '$headers = @get_headers("http://127.0.0.1/up"); exit($headers !== false && str_contains($headers[0], "200") ? 0 : 1);'; then
    healthy=1
    break
  fi
  sleep 2
done

if [ "$healthy" -ne 1 ]; then
  docker_cmd logs laravel-app
  echo "New container failed its /up health check." >&2
  exit 1
fi

deployed=1
if [ "$previous" -eq 1 ]; then
  docker_cmd rm -f laravel-app-previous
fi
EOF
