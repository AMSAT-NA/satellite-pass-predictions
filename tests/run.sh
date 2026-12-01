#!/bin/sh
# Runs the test suite: starts the frontend and API under PHP's built-in
# server with the stand-in predict, then runs tests/tests.php against it.
#   tests/run.sh            (needs php and GNU coreutils: timeout, date)
set -eu
ROOT=$(cd "$(dirname "$0")/.." && pwd)
PORT=${TEST_PORT:-8081}
WORK=$(mktemp -d)

export PREDICT_BIN="$ROOT/tests/fixtures/fake-predict"
export PREDICT_TLE="$WORK/predict.tle"
export SATELLITES_FILE="$ROOT/tests/fixtures/satellites.json"
export FAKE_PREDICT_LOG="$WORK/predict.log"
export FAKE_PREDICT_MODE="$WORK/predict.mode"
export API_INTERNAL_URL="http://127.0.0.1:$PORT/api/v1"
export TEST_BASE_URL="http://127.0.0.1:$PORT"
export TEST_WORK="$WORK"
export BANNER_FILE="$WORK/banner.md"
export APP_COMMIT_SHA=0123456789abcdef0123456789abcdef01234567
export APP_DEPLOYED_AT=2026-11-29T12:34:56Z
cp "$ROOT/tests/fixtures/predict.tle" "$PREDICT_TLE"

# The frontend calls the API on the same server, so it needs more than one worker.
PHP_CLI_SERVER_WORKERS=4 php -S "127.0.0.1:$PORT" "$ROOT/tests/router.php" > "$WORK/server.log" 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true; rm -rf "$WORK"' EXIT

i=0
until php -r 'exit(@file_get_contents(getenv("TEST_BASE_URL") . "/api/v1/index.php") === false ? 1 : 0);'; do
	i=$((i + 1)); [ $i -lt 50 ] || { echo "server did not start"; cat "$WORK/server.log"; exit 1; }
	sleep 0.2
done

status=0
php "$ROOT/tests/tests.php" || status=$?
if [ $status -ne 0 ]; then echo "--- server log"; cat "$WORK/server.log"; fi
exit $status
