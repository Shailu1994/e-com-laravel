#!/usr/bin/env bash
set -Eeuo pipefail

find . -type f \( -name '*.php' -o -name artisan \) \
    ! -name '*.blade.php' \
    ! -path './.git/*' \
    ! -path './vendor/*' \
    ! -path './node_modules/*' \
    ! -path './storage/*' \
    ! -path './bootstrap/cache/*' \
    -print0 | xargs -0 -r -n1 php -l

php artisan view:clear
php artisan view:cache
find storage/framework/views -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
vendor/bin/pint --test
php artisan test
