#!/bin/sh
# Use a disposable path repository to verify the published 1.1.0 tag and local 2.x.
set -eu
repo=$(pwd)
work=$(mktemp -d)
mkdir "$work/legacy" "$work/app"
git archive V1.1.0 | tar xf - -C "$work/legacy"
cd "$work/app"
cat > composer.json <<JSON
{
    "repositories": [
        {"type": "path", "url": "$repo", "canonical": false, "options": {"versions": {"jaby/sms": "2.1.2"}}},
        {"type": "path", "url": "$work/legacy", "options": {"versions": {"jaby/sms": "1.1.0"}}}
    ],
    "require": {"jaby/sms": "^1.0", "laravel/framework": "^12.0"}
}
JSON
composer install --no-plugins --no-scripts --no-interaction --no-progress
cp vendor/jaby/sms/src/config/sms.php published.php
composer update jaby/sms --no-plugins --no-scripts --no-interaction --no-progress
php -r 'require "vendor/autoload.php"; exit(Composer\InstalledVersions::getPrettyVersion("jaby/sms") === "1.1.0" ? 0 : 1);'
composer require 'jaby/sms:^2.0' --no-plugins --no-scripts --no-interaction --no-progress
cmp published.php "$work/legacy/src/config/sms.php"
php -r 'require "vendor/autoload.php"; exit(Composer\InstalledVersions::getPrettyVersion("jaby/sms") === "2.1.2" ? 0 : 1);'
php "$repo/tests/laravel.php" "$work/app/vendor/autoload.php" "$work/app/published.php"
