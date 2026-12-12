#!/bin/sh
set -eu
work=$(mktemp -d)
for framework in "$@"; do
    path="$work/$framework"
    mkdir "$path"
    php tests/fixtures/project.php "$framework" > "$path/composer.json"
    composer install --working-dir="$path" --no-interaction --no-progress --no-plugins --no-scripts --prefer-dist
    composer check-platform-reqs --working-dir="$path"
    if [ "$framework" = plain ]; then
        php tests/standalone.php "$path/vendor/autoload.php"
    else
        php tests/laravel.php "$path/vendor/autoload.php"
    fi
done
