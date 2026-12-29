#!/usr/bin/env bash
set -Eeuo pipefail

composer validate --strict --no-check-publish
cp .env.example .env
composer install --no-interaction --prefer-dist --no-progress
php artisan key:generate --force
npm ci
npm run build
