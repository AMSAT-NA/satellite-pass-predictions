#!/bin/sh
# compare-engine.sh: run the same predict commands with a given engine and
# elements file, and write every result to one file, so two engines can be
# compared with sha256sum and diff.
#
#   sh compare-engine.sh PREDICT_BIN TLE_FILE OUTPUT_FILE [START_EPOCH]
#
# For every satellite in TLE_FILE it runs, in the app's argument format:
#   - a pass prediction (-p) from four observer locations
#   - a 3-hour track (-f, one line a minute)
# all from the same fixed start time, so the output doesn't depend on when
# or where the script runs. Default start: 2026-12-05 00:00:00 UTC.
set -u

BIN=${1:?predict binary}
TLE=${2:?elements file}
OUT=${3:?output file}
START=${4:-1796428800}

[ -x "$BIN" ] || { echo "not executable: $BIN" >&2; exit 1; }
[ -r "$TLE" ] || { echo "not readable: $TLE" >&2; exit 1; }

# Observer locations as the app passes them: !name,lat,lon(west positive),alt
QTHS='!DC,38.900000,77.040000,20
!SYD,-33.870000,-151.210000,40
!BKK,13.750000,-100.500000,5
!FAI,64.840000,147.720000,140'

# Catalog numbers from line 1 of each element set, as the app looks them up
IDS=$(awk 'substr($0,1,2)=="1 " { n = substr($0,3,5); sub(/^ +/, "", n); print n + 0 }' "$TLE" | sort -n | uniq)
[ -n "$IDS" ] || { echo "no element sets in $TLE" >&2; exit 1; }

run() {
	# predict prompts on a terminal if it's missing its setup, so no stdin,
	# and a timeout in case it hangs anyway
	timeout 20 "$BIN" -t "$TLE" "$@" </dev/null 2>&1
	echo "[exit $?]"
}

{
	echo "# start $START, $(echo "$IDS" | wc -l | tr -d ' ') satellites, elements sha256 $(sha256sum "$TLE" | cut -c1-16)"
	for id in $IDS; do
		echo "$QTHS" | while IFS= read -r q; do
			echo "== ${id}U -p ${q%%,*}"
			run -q "$q" -p "${id}U" "$START"
		done
		echo "== ${id}U -f 180m"
		run -q '!AMSAT,37,122,200,' -f "${id}U" "$START" '+180m'
	done
} > "$OUT"

echo "wrote $OUT: $(wc -l < "$OUT") lines, sha256 $(sha256sum "$OUT" | cut -d' ' -f1)"
