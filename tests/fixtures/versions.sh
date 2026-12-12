#!/bin/sh
# Simulate a release in a disposable Git repository. No tags are created in the checkout.
set -eu
work=$(mktemp -d)
git init --quiet --bare --initial-branch=main "$work/package.git"
git --git-dir="$work/package.git" fetch --quiet --no-tags "$(pwd)" HEAD:refs/heads/main \
    refs/tags/V1.1.0:refs/tags/V1.1.0 refs/tags/2.0.0:refs/tags/2.0.0 \
    refs/tags/2.1.0:refs/tags/2.1.0 refs/tags/2.1.1:refs/tags/2.1.1 refs/tags/2.1.2:refs/tags/2.1.2
git --git-dir="$work/package.git" tag 2.1.3-beta.1 HEAD
git --git-dir="$work/package.git" tag 2.1.3 HEAD
for version in 7.4.33 8.6.0; do
    mkdir "$work/$version"
    (
        cd "$work/$version"
        cat > composer.json <<JSON
{
    "config": {"platform": {"php": "$version"}},
    "repositories": [
        {"type": "vcs", "url": "$work/package.git"},
        {"packagist.org": false}
    ]
}
JSON
        composer require jaby/sms --no-interaction --no-plugins --no-scripts --no-progress --no-audit
        php -r '
            $lock = json_decode(file_get_contents("composer.lock"), true);
            $packages = $lock["packages"];
            if (count($packages) !== 1 || $packages[0]["name"] !== "jaby/sms" || $packages[0]["version"] !== "2.1.3") {
                throw new RuntimeException("Expected the stable release without Laravel");
            }
        '
    )
done
