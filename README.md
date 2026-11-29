# satellite-pass-predictions

AMSAT Online Satellite Pass Predictions Tool: the pages at <https://www.amsat.org/track/> that list upcoming passes for a location, draw a satellite's current ground track, and serve a small JSON API.

> **Status:** `track/` is the code running on www.amsat.org since 29 November 2026, including the security fix to its input handling. Making it self-contained (dependencies, layout, container, CI/CD) is tracked in #2.

## What's here

| Path | What it is |
|---|---|
| `track/index.php` | Pass prediction form and results table |
| `track/satloc.php` | Current position and ground-track map |
| `track/tracking.php` | Runs the `predict` engine and parses its output |
| `track/safe_input.php` | Request validation, output escaping, and the only place `predict` is run (`trk_run()`). All request data goes through it |
| `track/objects.php` | Satellite name to NORAD number list. Generated on the server by the TLE update job; this is a snapshot |
| `track/en.php`, `track/es.php` | Page text in English and Spanish |
| `track/api/v1/passes.php` | JSON API: `?objects` lists satellites; `?location=<grid>&object=<name>` gives the next 10 passes |
| `track/api/v1/tracking.php`, `maidenhead.php` | The API's copy of the engine wrapper, and grid-square conversion |

## What isn't here

- **The `predict` engine.** The pages call AMSAT builds of KD2BD's PREDICT (`/var/amsat/bin/predict-ptw7`, `predict-ptw8`). These builds accept the observer location directly on the command line (`-q !name,lat,lon,alt`). Their source isn't in this repository yet.
- **www.amsat.org site files** that the pages include: `paths.inc` (sets `$root` and site helper functions) and the `lib/head.inc` / `lib/foot.inc` page templates.
- **Keplerian elements.** `predict` reads `/var/amsat/tle/predict.tle`, which the server's TLE job keeps up to date.

## Credits

- Web application concept, design and development: Emily Clarke, W0EEC
- PREDICT engine: John A. Magliacane, KD2BD
- Satellite list ordering: K6VUG (2015)
- Clock-offset fix on the tracking map: KB5MU (2010)
- Maintenance: jfitzgerald (JBF in code comments)

## Licence

GNU General Public License, version 2 or (at your option) any later version. See [LICENSE](LICENSE). The licence matches PREDICT's, which is distributed under GPL version 2 or later.
