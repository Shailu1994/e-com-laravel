# ecom-laravel

Laravel 13 / PHP 8.6 shop API plus a small authenticated group chat (Blade + Alpine, Laravel Reverb).

Fortify already provides login, registration, email verification, and 2FA. Chat routes sit behind `auth` and `verified`.

## Setup

```bash
cd ecom-laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
```

Or: `composer run setup`.

## Production Docker image

Build the PHP 8.6-FPM image and its production Composer dependencies and frontend assets:

```bash
docker build -t ecom-laravel:production .
```

The [Dockerfile](./Dockerfile) serves FastCGI on port `9000`, not HTTP; put it behind Nginx or another FastCGI-capable web server and keep that port on a private network. Provide `APP_KEY` and database, cache, queue, and Reverb settings through the deployment platform, not the image. Run `php artisan migrate --force` as a release step, and run queue workers and Reverb as separate processes using the same image. Configure the HTTP proxy upload limit to at least `12M` for chat attachments.

## Continuous integration

GitHub Actions runs dedicated workflows on pushes to `main` and pull requests:

- `setup.yml` validates Composer, PHP, Laravel migrations, Node dependencies, and the frontend build.
- `syntax.yml` checks project PHP files and compiles/lints Blade templates.
- `tests.yml` runs the full PHPUnit suite.
- `psr12.yml` checks PHP formatting with Laravel Pint's PSR-12 preset.

The workflows use PHP 8.6; the setup workflow also uses Node.js 22.

## Required `.env` variables

Do not commit real secrets. Use `.env` locally and keep placeholders in `.env.example`.

| Variable | Purpose |
| --- | --- |
| `APP_KEY` | Application encryption key |
| `APP_URL` | App URL (default `http://localhost:8000`) |
| `DB_*` | Database connection |
| `FILESYSTEM_DISK` | Default disk (`local` stores files under `storage/app/private`) |
| `CHAT_DISK` | Disk for chat uploads (defaults to `FILESYSTEM_DISK`) |
| `CHAT_MAX_FILE_KB` | Max upload size in kilobytes (default `5120`) |
| `CHAT_CACHE_TTL` | Inbox/unread cache lifetime in seconds (default `300`) |
| `CHAT_MESSAGES_PER_PAGE` | Message history page size (default `20`) |
| `BROADCAST_CONNECTION` | Set to `reverb` for realtime chat |
| `REVERB_APP_ID` | Reverb application id |
| `REVERB_APP_KEY` | Public Reverb key (also exposed to Vite) |
| `REVERB_APP_SECRET` | Reverb secret (server only) |
| `REVERB_HOST` / `REVERB_PORT` / `REVERB_SCHEME` | Client websocket host (`localhost`, `8080`, `http` locally) |
| `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` | Bind address for `php artisan reverb:start` |
| `VITE_REVERB_APP_KEY` | Usually `"${REVERB_APP_KEY}"` |
| `VITE_REVERB_HOST` | Usually `"${REVERB_HOST}"` |
| `VITE_REVERB_PORT` | Usually `"${REVERB_PORT}"` |
| `VITE_REVERB_SCHEME` | Usually `"${REVERB_SCHEME}"` |
| `CACHE_STORE` | Inbox/unread cache (`database` or `redis` in production) |

## Migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

Chat tables: `chats`, `chat_user`, `messages`, `message_attachments`.

Seeded logins, roles, and what each account can open are in [DEMO_USERS.md](DEMO_USERS.md). Every password is `password`.

## Tests

```bash
php artisan test
# or
composer test
```

`composer test` also runs Pint and PHPStan.

Chat coverage lives in:

- `tests/Feature/ChatPermissionTest.php`
- `tests/Feature/ChatMessageTest.php`
- `tests/Feature/ChatUploadTest.php`
- `tests/Feature/ChatCacheTest.php`

## Frontend

```bash
npm install
npm run build
npm run dev
```

The chat UI is Blade + Alpine at `/chats`. Files are stored privately; downloads go through authorized routes and never expose storage paths.

## Run Reverb locally

Use three processes (or run the HTTP server and Reverb in two terminals while Vite is optional after `npm run build`):

```bash
php artisan serve
php artisan reverb:start
npm run dev
```

Open `http://localhost:8000/chats` after signing in.

Reverb must match the `REVERB_*` / `VITE_REVERB_*` values above. `BROADCAST_CONNECTION` must be `reverb`. Queue can stay `sync` or `database`; chat events broadcast immediately (`ShouldBroadcastNow`).
