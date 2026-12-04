# predict engine

The API runs **PREDICT 2.3.1** by John A. Magliacane, KD2BD (<https://www.qsl.net/kd2bd/predict.html>), with AMSAT's changes applied. The image builds it from this folder (`build.sh`, called by `api/v1/Dockerfile`) and installs it as `/usr/local/bin/predict-ptw`.

| File | What it is |
|---|---|
| `predict-2.3.1.tar.gz` | Stock PREDICT 2.3.1 source, unchanged. SHA-256 `3ea626cadf1edf984e49e91891f9fd5cb38f6d83c5cd6e6693e8aecb2d289056`; `build.sh` checks it |
| `patches/01-ptw-satellites-and-inline-qth.patch` | AMSAT's "ptw" changes by Joe Fitzgerald, KM1P (Dec 2024): 200 satellites instead of 24, and `-q '!name,lat,lon,alt'` for an inline observer location |
| `patches/02-container-paths.patch` | Data directory `/usr/local/share/predict/` and sound off, for the container |
| `build.sh` | Checks the tarball, applies the patches, compiles with the flags from PREDICT's own `build` script |

## Where it came from

On dallas190 the engine was `/var/amsat/bin/predict-ptw8`, built on 2024-12-19 from `/home/jfitzgerald/ptw6/predict-2.3.1/`, alongside the stock tarball `/home/jfitzgerald/predict-2.3.1.tar.gz`. Patch 01 is the `diff` between the two trees, `predict.c` only. Checks on 2026-11-29:

- `predict-ptw8` and the tree's own `ptw8` file are byte-identical. `predict-ptw7` is the tree's earlier `predict` build from 2024-12-17.
- Rebuilt on dallas190 from the current tree, the binary gave output identical to `predict-ptw8` for ISS, SO-50 and AO-91: a pass prediction and a 3-hour track each, in the app's argument format.
- Built here (stock tarball + patches + `build.sh`), it gives the same output as a direct build of the patched tree.

Check on 2026-12-04, the engine in the deployed API image against `predict-ptw8` on dallas190: [`tools/compare-engine.sh`](../../../tools/compare-engine.sh) ran pass predictions from four locations and a 3-hour track for every satellite in the production elements file (one snapshot of `/data/predict.tle`, used on both machines, fixed start time). The two outputs were identical (same line count and SHA-256).

## License

**This folder is licensed differently from the rest of the repository.** PREDICT is free software under the GNU General Public License, version 2 or (at your option) any later version. Everything in this folder (the stock tarball, AMSAT's patches and `build.sh`) is distributed under those terms; the license text is [`COPYING`](COPYING) here, and also inside the tarball. The rest of the repository is MIT-licensed. That's possible because the application runs the engine as a separate program and never links to or includes its code.

Together, the tarball, the patches and `build.sh` are the complete corresponding source for the engine in the API image.
