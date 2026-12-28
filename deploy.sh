#!/usr/bin/env bash
#
# Puts the latest version from GitHub on the live site.
# Run it on the server, inside the project folder: bash deploy.sh

main() {
    set -euo pipefail
    cd "$(dirname "$0")"

    echo "Checking GitHub..."
    git fetch origin main

    if [ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ]; then
        echo "The files are already up to date."
    else
        # The packages live in the vendor folder, which is not on GitHub.
        if ! git diff --quiet HEAD origin/main -- composer.lock; then
            if [ "${1:-}" != "--packages-ready" ]; then
                echo "STOP: this update changes the PHP packages (composer.lock)."
                echo "Nothing was changed. Upload the new vendor folder first, then run:"
                echo "  bash deploy.sh --packages-ready"
                exit 1
            fi
        fi

        git merge --ff-only origin/main
    fi

    php artisan migrate --force
    php artisan optimize:clear
    php artisan optimize || { php artisan optimize:clear; echo "Note: the speed cache was skipped."; }

    echo "DONE - the live site is on: $(git log -1 --format='%h %s')"
}

main "$@"
exit
