# satellite-pass-predictions

AMSAT Online Satellite Pass Predictions Tool: the pages at <https://www.amsat.org/track/> that list upcoming passes for a location, draw a satellite's current ground track, and serve a JSON API.

> **Status:** restructured to run as two containers, following [satellite-status](https://github.com/AMSAT-NA/satellite-status). Not deployed from this repo yet. The live site still runs the pre-restructure code on dallas190. What's left is in the [to-do list](#to-do-dockerized-deployment-on-azure193); the main blocker is the predict engine source.

## Repository structure

| Path | What it is |
|---|---|
| `frontend/v1/` | Pages served at `/track/`: `index.php` (pass prediction form and results), `satloc.php` (tracking map), `lang/` (English and Spanish text), `assets/` (map image, JavaScript, CSS), `lib/bootstrap.php` (config, input checks, API client, layout). Never runs predict; reads everything from the API |
| `api/v1/` | API served at `/track/api/v1/`: `passes.php`, `track.php`, `health.php`, `index.php`. `lib/` holds the only code that runs predict (`predict.php` via `spp_run()` in `input.php`); `data/satellites.json` is the default satellite list |
| `docs/api.md` | [API documentation](docs/api.md) |
| `tests/` | Test suite and the stand-in predict (`fixtures/fake-predict`) |
| `docker-compose.yml` | Local development stack |
| `deploy/docker-compose.yml` | Production stack for azure193, shipped by CD |
| `.github/workflows/` | `cd.yml` (runs `ci.yml`, then deploys from main) |

## Configuration

Environment variables, all optional. See `.env.example`.

| Variable | Container | Default | Meaning |
|---|---|---|---|
| `PREDICT_BIN` | api | `/usr/local/bin/predict-ptw` | AMSAT build of PREDICT that accepts the observer location inline (`-q '!name,lat,lon,alt'`) |
| `PREDICT_TLE` | api | `/data/predict.tle` | Keplerian elements predict reads |
| `SATELLITES_FILE` | api | `api/v1/data/satellites.json` | Satellite name → NORAD number (JSON object) |
| `PREDICT_TIMEOUT` | api | `2` | Seconds before a predict run is killed |
| `TLE_MAX_AGE_HOURS` | api | `72` | Elements older than this make `health.php` report `stale` |
| `API_INTERNAL_URL` | frontend | `http://api/track/api/v1` | Where the frontend reaches the API |
| `STORE_URL` | frontend | `https://www.amsat.org` | "Full featured tracking software" link |
| `COOKIE_DOMAIN` | frontend | empty (this host only) | Domain for the saved-location cookie |
| `API_TIMEOUT` | frontend | `120` | Seconds to wait for the API (a 50-pass prediction runs predict up to 50 times) |
| `PUBLIC_HOST` | deploy | — | The app's sub-domain; Traefik routes `/track` and `/track/api` on it |
| `APP_COMMIT_SHA` | api | `dev` | Set by CD; reported by `health.php` |

## Local development

```bash
docker compose up --build
# pages: http://localhost:8080/track/    API: http://localhost:8081/track/api/v1/
```

The local stack mounts the stand-in predict from `tests/fixtures/`, so results are canned (every satellite has the same 4-minute pass), not real orbits.

Without Docker: `PREDICT_BIN=$PWD/tests/fixtures/fake-predict PREDICT_TLE=$PWD/tests/fixtures/predict.tle API_INTERNAL_URL=http://127.0.0.1:8081/track/api/v1 PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8081 tests/router.php`

## Testing

```bash
tests/run.sh
```

Starts both apps under PHP's built-in server with the stand-in predict and checks:
- the API's responses and errors
- the arguments predict receives
- rejection of injection attempts
- the prediction page, the tracking map and the saved-location cookie
- that `lib/`, `data/` and `lang/` are never served

Needs PHP 8 with the default extensions, plus GNU `timeout` and `date`.

CI runs on every push and pull request:
- PHP lint, plus a ban on `extract()` and on running programs outside `spp_run()`
- the tests
- a Docker build of both images and a smoke test of them running together

## To do: dockerized deployment on azure193

Done in the restructure (#2):

- [x] `frontend/v1` + `api/v1` layout; `track/` prefix removed; one engine wrapper; dead code removed
- [x] All paths and settings from environment variables
- [x] Satellite list is JSON data, not generated PHP
- [x] Site templates (`paths.inc`, `lib/head.inc`, `lib/foot.inc`) and the missing map and grid-square JavaScript replaced with code in this repo
- [x] API documented ([docs/api.md](docs/api.md)); `lat`/`lon`/`alt`/`count`, `LOS_time`, `track.php` and `health.php` added
- [x] Tests, CI, Dockerfiles, local and production compose files, CD workflow (switched off)

Remaining, in order. Scope is deliberately limited to containerizing the app with CI/CD: the satellite-status v2 frontend is expected to take over pass prediction and tracking, so this app may be retired after that.

1. **predict engine** (blocked on the source from jfitzgerald)
   - [ ] Add the ptw source under `predict/`, with its GPL notices
   - [ ] Find out how `predict-ptw7` (used by the old API) and `predict-ptw8` (used by the old pages) differ, and settle on one build
   - [ ] Build it in a stage of `api/v1/Dockerfile` and install it as `/usr/local/bin/predict-ptw`. Check what it needs in `~/.predict/`
   - [ ] Check the container's predictions against dallas190's for the same satellites, location and time
2. **Keplerian elements and satellite list on azure193**
   - [ ] Find out how tlemgr's `daily_update` builds `/var/amsat/tle/predict.tle` and `objects.php` on dallas190
   - [ ] Keep `/opt/services/satellite-pass-predictions/data/predict.tle` current on azure193 (a scheduled fetch, or a sync container in the compose file). `health.php` reports `stale` when it falls behind
   - [ ] Have the job write `satellites.json` instead of `objects.php`, put it in the same `data/` folder and set `SATELLITES_FILE=/data/satellites.json`
3. **GitHub and Azure setup** (same names as satellite-status)
   - [ ] Add a federated credential for this repository's `main` branch to the ACR app registration (OIDC)
   - [ ] Repository variables: `AZURE_ACR_CLIENT_ID`, `AZURE_TENANT_ID`, `AZURE_SUBSCRIPTION_ID`, `AZURE_ACR_NAME`, `HOST_ADDRESS`, `HOST_USER`, `PUBLIC_HOST`, `STORE_URL`, `COOKIE_DOMAIN`
   - [ ] Repository secrets: `HOST_DEPLOY_KEY`, `AZURE_ACR_CLIENT_SECRET`
   - [ ] Set `DEPLOY_ENABLED=true` once items 1 and 2 are done
4. **Sub-domain and redirect** (the app gets its own host name, like `status.amsat.org`)
   - [ ] Choose the sub-domain (being decided by the IT team) and set it as `PUBLIC_HOST`. The app keeps its `/track/...` paths on the new host
   - [ ] Add the DNS record to azure193 in amsat-it-infra's Terraform, as for `status.amsat.org`
   - [ ] Cloudflare redirect `www.amsat.org/track/*` → `https://<sub-domain>/track/*`, keeping the path and query string, so old links and API clients keep working
5. **Cutover**
   - [ ] Check dallas190's access logs for outside users of `passes.php`, and check they follow redirects
   - [ ] Add the Cloudflare redirect, watch for a few days, then disable `/track` on dallas190
   - [ ] Document the service in amsat-it-infra (this repo owns `/opt/services/satellite-pass-predictions/`) and add an Uptime Kuma monitor on `health.php`
   - [ ] Remove the dallas190 copy, and the `predict-ptw*` binaries and tlemgr steps if nothing else uses them

## Credits

- Web application concept, design and development: Emily Clarke, W0EEC
- PREDICT engine: John A. Magliacane, KD2BD
- Satellite list ordering: K6VUG (2015)
- Clock-offset fix on the tracking map: KB5MU (2010)
- Maintenance: jfitzgerald (JBF in code comments)
- Spanish translation: Ignacio Martínez, CE2MH

## Licence

GNU General Public License, version 2 or (at your option) any later version. See [LICENSE](LICENSE). The licence matches PREDICT's, which is distributed under GPL version 2 or later.
