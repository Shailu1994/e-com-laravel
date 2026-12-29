#!/usr/bin/env bash
set -Eeuo pipefail
trap 'echo "Failed at line $LINENO: $BASH_COMMAND" >&2' ERR
: "${EC2_HOST:?EC2_HOST secret is required}"
: "${EC2_SSH_KEY:?EC2_SSH_KEY secret is required}"
: "${EC2_KNOWN_HOSTS:?EC2_KNOWN_HOSTS secret is required}"
: "${IMAGE_TAG:?IMAGE_TAG is required}"

mkdir -p ~/.ssh
printf '%s\n' "$EC2_SSH_KEY" > ~/.ssh/key
chmod 600 ~/.ssh/key
printf '%s\n' "$EC2_KNOWN_HOSTS" > ~/.ssh/known_hosts

ssh -i ~/.ssh/key -o BatchMode=yes "ubuntu@${EC2_HOST}" "IMAGE='${IMAGE_TAG}' bash -s" <<'EOF'
set -eu
docker network inspect appnet >/dev/null
test -r /home/ubuntu/app.env

if docker inspect laravel-app-previous >/dev/null 2>&1; then
  echo "Found a previous rollback container; resolve it before deploying." >&2
  exit 1
fi

docker pull "$IMAGE"
docker run --rm --user www-data --network appnet \
  --env-file /home/ubuntu/app.env \
  -v appdata:/var/www/html/storage/app \
  "$IMAGE" php artisan migrate --force

previous=0
old_stopped=0
new_container=0
deployed=0
rollback() {
  status=$?
  trap - EXIT
  if [ "$deployed" -eq 0 ]; then
    if [ "$new_container" -eq 1 ]; then
      docker rm -f laravel-app >/dev/null 2>&1 || true
    fi
    if [ "$previous" -eq 1 ]; then
      docker rename laravel-app-previous laravel-app
      docker start laravel-app
    elif [ "$old_stopped" -eq 1 ]; then
      docker start laravel-app
    fi
  fi
  exit "$status"
}
trap rollback EXIT

if docker inspect laravel-app >/dev/null 2>&1; then
  docker stop laravel-app
  old_stopped=1
  docker rename laravel-app laravel-app-previous
  previous=1
fi

new_container=1
docker run -d --name laravel-app --network appnet --restart unless-stopped \
  -p 80:80 --env-file /home/ubuntu/app.env \
  -v appdata:/var/www/html/storage/app "$IMAGE"

healthy=0
for attempt in $(seq 1 30); do
  if docker exec laravel-app php -r '$headers = @get_headers("http://127.0.0.1/up"); exit($headers !== false && str_contains($headers[0], "200") ? 0 : 1);'; then
    healthy=1
    break
  fi
  sleep 2
done

if [ "$healthy" -ne 1 ]; then
  docker logs laravel-app
  echo "New container failed its /up health check." >&2
  exit 1
fi

deployed=1
if [ "$previous" -eq 1 ]; then
  docker rm -f laravel-app-previous
fi
EOF
