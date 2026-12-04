#!/bin/sh
# SPDX-License-Identifier: GPL-2.0-or-later (like the rest of api/v1/predict/; see COPYING)
# Builds the AMSAT predict engine: stock KD2BD PREDICT 2.3.1 plus the
# patches in patches/, compiled with the flags of PREDICT's own build
# script (as used for predict-ptw8 on dallas190).
#   predict/build.sh <output-binary>
# Needs a C compiler and the ncurses headers; ALSA headers are optional
# (sound is off in this build anyway).
set -eu
HERE=$(cd "$(dirname "$0")" && pwd)
OUT=${1:?usage: build.sh <output-binary>}
SHA256=3ea626cadf1edf984e49e91891f9fd5cb38f6d83c5cd6e6693e8aecb2d289056

echo "$SHA256  $HERE/predict-2.3.1.tar.gz" | sha256sum -c -
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT
tar --no-same-owner -xzf "$HERE/predict-2.3.1.tar.gz" -C "$WORK"
cd "$WORK/predict-2.3.1"
for p in "$HERE"/patches/*.patch; do
	patch -p1 --no-backup-if-mismatch --forward < "$p"
done

ASOUND=""
if printf '#include <alsa/asoundlib.h>\n' | cc -E - >/dev/null 2>&1; then ASOUND="-lasound"; fi
cc -Wall -Wno-format-truncation -O3 -s -fomit-frame-pointer predict.c -lncurses -pthread $ASOUND -o "$OUT" -lm
echo "built $OUT"
