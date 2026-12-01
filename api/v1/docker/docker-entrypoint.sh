#!/bin/sh
# API container entrypoint: syncs the satellite list and elements once,
# starts the scheduler, then hands over to the official PHP image's
# entrypoint and Apache. Same pattern as satellite-status.
#
# The sync and the scheduler run as www-data in the background, so Apache
# starts at once; until the first sync finishes, health.php reports "down".
#
# FEED_SCHEDULER=off skips both (local dev and CI use fixture files).
set -e

if [ "${FEED_SCHEDULER:-on}" != "off" ]; then
    setpriv --reuid=www-data --regid=www-data --init-groups sh -c '
        php /opt/satellite-pass-predictions/bin/feed-sync.php
        exec supercronic /etc/satellite-pass-predictions/crontab
    ' &
fi

exec docker-php-entrypoint "$@"
