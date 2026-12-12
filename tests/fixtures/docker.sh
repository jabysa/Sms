#!/bin/sh
# Mount only the read-only checkout. Composer installs into each disposable container.
set -eu
for version in "$@"; do
    case "$version" in
        7.4|8.0) frameworks="6 7 8" ;;
        8.1) frameworks="8 9 10" ;;
        8.2) frameworks="9 10 11 12" ;;
        8.3) frameworks="10 11 12 13" ;;
        8.4) frameworks="11 12 13" ;;
        8.5) frameworks="12 13" ;;
        8.6) frameworks="13" ;;
        *) echo 'Pass one or more PHP versions from 7.4 through 8.6.' >&2; exit 1 ;;
    esac
    if [ "$version" = 8.0 ]; then frameworks="$frameworks 9"; fi
    case "$version" in
        7.4|8.0|8.1|8.2|8.3) composer=2.8 ;;
        *) composer=2 ;;
    esac
    image="jaby-sms-test:$version"
    docker build -t "$image" - <<EOF
FROM composer:$composer AS deps
FROM php:$version-cli
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY --from=deps /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
EOF
    docker run --rm --mount "type=bind,source=$(pwd),target=/app,readonly" "$image" composer test
    docker run --rm --mount "type=bind,source=$(pwd),target=/app,readonly" "$image" sh tests/fixtures/install.sh plain $frameworks
done
