# satellite-pass-predictions

AMSAT Online Satellite Pass Predictions Tool: pages that list upcoming passes for a location and draw a satellite's current ground track, plus a JSON API ([documentation](https://predict.amsat.org/api/v1/overview.php), [Swagger UI](https://predict.amsat.org/api/v1/docs.php)). Live today at <https://www.amsat.org/track/>; moving to <https://predict.amsat.org>.

> **Status:** running since 2026-12-01 at <https://predict.amsat.org> (track.amsat.org until 2026-12-06), not yet in production: two containers on azure193 following [satellite-status](https://github.com/AMSAT-NA/satellite-status), deployed by this repo's CD, with the predict engine built from source. www.amsat.org/track still runs the old code on dallas190 until the cutover; see the [to-do list](#to-do-dockerized-deployment-on-azure193).

## Repository structure

| Path | What it is |
|---|---|
| `frontend/v1/` | Pages served at `/`: `index.php` (pass prediction form and results), `satloc.php` (tracking map), `lang/` (English and Spanish text), `assets/` (map image, JavaScript, CSS), `lib/bootstrap.php` (config, input checks, API client, layout). Never runs predict; reads everything from the API |
| `api/v1/` | API served at `/api/v1/`: `passes.php`, `track.php`, `health.php`; the documentation, as in satellite-status: `overview.php` (for people), `docs.php` (Swagger UI), `openapi.php` serving `openapi.json` (the OpenAPI 3.0 contract, generated from `openapi_spec.php` by swagger-php; see [the convention](docs/agents/api-docs-convention.md)), and `index.php` (JSON discovery document, also at `/api/`). `lib/` holds the only code that runs predict (`predict.php`, via `spp_run()` in `input.php`) and the GP feed sync (`gpfeed.php`) |
| `api/v1/predict/` | The predict engine's source: stock PREDICT 2.3.1, AMSAT's patches and the build script. See [its README](api/v1/predict/README.md) |
| `api/v1/docker/` | Image-only files: the feed-sync job (`bin/feed-sync.php`), its `crontab`, the entrypoint, the Apache config |
| `frontend/v1/banner.php`, `content/` | Site banner (see [below](#site-banner)) |
| `docs/agents/` | Conventions for issues, PRs and the CHANGELOG, for people and AI agents ([docs/agents](docs/agents/index.md)) |
| `CHANGELOG`, `ACKNOWLEDGMENTS.md` | [Changelog](CHANGELOG) and [acknowledgments](ACKNOWLEDGMENTS.md), linked from the page footer |
| `tools/compare-engine.sh` | Runs a fixed set of predict commands with a given engine and elements file, for comparing two engine builds (see [the predict README](api/v1/predict/README.md#where-it-came-from)) |
| `tests/` | Test suite, the stand-in predict and fixtures ([tests/fixtures/README.md](tests/fixtures/README.md)) |
| `docker-compose.yml` | Local development stack |
| `deploy/docker-compose.yml` | Production stack for azure193, shipped by CD |
| `.github/workflows/` | `cd.yml` (runs `ci.yml`, then deploys from main) |

## Satellite list and elements

**Source:** the **AMSAT GP feed**, at the address in the `GPDATA_FEED_URL` repository variable (currently `https://newark192.amsat.org/gpdata/current/daily-bulletin.json`). satellite-status reads its NORAD numbers from the same feed. It's a JSON list of GP records in OMM format; each record has a name (`AMSAT_NAME`), a NORAD number and the orbital elements.

The API container keeps both files predict needs current from it. The sync:
- runs at container start and then twice a day (supercronic, `api/v1/docker/crontab`)
- writes `/data/satellites.json` (name → NORAD number) and `/data/predict.tle` into the container's data volume, converting each record's OMM elements to the TLE lines predict reads. Records that already carry `TLE_LINE1`/`TLE_LINE2` are used as they are
- skips records without a NORAD number, without usable elements, or with a NORAD number above 99999, which doesn't fit a TLE. It names each skipped record and the reason
- validates the whole feed before writing, and if the feed is unusable keeps the current files

`health.php` reports the last run, and `stale` once the elements are older than `TLE_MAX_AGE_HOURS`. To run it by hand: `docker compose exec api php /opt/satellite-pass-predictions/bin/feed-sync.php`.

### How this differs from dallas190

On dallas190 the list and elements came from tlemgr's cron jobs (`daily_update` twice a day, plus `weekly_update` and `historical_tles`). These wrote `/var/amsat/tle/predict.tle` and generated `track/objects.php`. That's a different source from the GP feed, so the satellite lists differ. Compared on 2026-11-29:

| | Satellites |
|---|---|
| In the GP feed, not on dallas190 | Horyu-4, ISAT, Sparrow, CUTE, HYPERVIEW-1G (RS66S) |
| On dallas190, not in the GP feed | LO-19, LASARsat, CroCube, FSI-SAT 2, OrigamiSat 2, ARICA 2, WASEDA-SAT-ZERO-II, MANGARO-II-Piscus, CO-128, MARINA |
| In the GP feed but skipped | HYDRA-W, SilverSat, LILIUM-4 (no NORAD number yet); SO-131 (NORAD number above 99999); HADES-ICM (SO-125) (elements not accepted; not investigated) |

The drift is known and accepted. Several of the missing satellites have probably re-entered. It'll only be looked into if users report a missing satellite. CI's `check-feed` job prints the current comparison on every run (against the dallas190 list saved in `tests/fixtures/satellites.json`).

## Configuration

Environment variables. See `.env.example`.

| Variable | Container | Default | Meaning |
|---|---|---|---|
| `GPDATA_FEED_URL` | api | — | **Required.** AMSAT GP feed (`https://`, or a local file for tests). Same value as satellite-status's repository variable |
| `FEED_SCHEDULER` | api | `on` | `off` skips the sync at start and the schedule |
| `PREDICT_BIN` | api | `/usr/local/bin/predict-ptw` | The predict engine, built into the image from `api/v1/predict/` |
| `PREDICT_TLE` | api | `/data/predict.tle` | Elements file predict reads; written by the sync |
| `SATELLITES_FILE` | api | `/data/satellites.json` | Satellite name → NORAD number; written by the sync |
| `PREDICT_TIMEOUT` | api | `2` | Seconds before a predict run is killed |
| `TLE_MAX_AGE_HOURS` | api | `72` | Elements older than this make `health.php` report `stale` |
| `API_INTERNAL_URL` | frontend | `http://api/api/v1` | Where the frontend reaches the API |
| `STORE_URL` | frontend | `https://www.amsat.org/shop/` | "The AMSAT Store" link |
| `COOKIE_DOMAIN` | frontend | empty (this host only) | Domain for the saved-location cookie. CD sets `.amsat.org`, the domain the old site used, so locations saved on www.amsat.org/track carry over |
| `API_TIMEOUT` | frontend | `120` | Seconds to wait for the API (a 50-pass prediction runs predict up to 50 times) |
| `BANNER_FILE` | frontend | `content/banner.md` | Site banner file |
| `APP_COMMIT_SHA` | both | — | Set by CD. Shown in the footer (short form) and reported by `health.php` |
| `APP_DEPLOYED_AT` | frontend | — | Set by CD. Footer shows "Last updated … UTC (commit …)" when both are set |

## Look

The pages keep the classic www.amsat.org/track look: the layout and colours of the old site template (`amsat-new`), in `frontend/v1/assets/style.css`, with the AMSAT `favicon.ico`. The masthead picture is `frontend/v1/assets/header.jpg`, the old site's `fahnen/4.jpg`. If it's removed, the masthead falls back to dark blue with the title in white.

## Site banner

Same approach as satellite-status. To show an announcement on both pages, create `content/banner.md` on the server: `/opt/services/satellite-pass-predictions/content/banner.md` on azure193. Markdown and raw HTML both work, and links always open in a new tab. The live banners on both sites use a light blue information box, which has to be HTML (Markdown can't set colours); `content/banner.md.example` has it ready to copy, with the same colours as status.amsat.org. It appears on the next page load, with no restart or deploy. Delete or empty the file to remove it. The file is never committed, and CD never touches it; `content/banner.md.example` is the template, and CD copies it next to the live file.

The pages show it in an `<iframe>` (`banner.php`), so a broken banner can't break the page around it.

## Local development

```bash
docker compose up --build
# pages: http://localhost:8080/    API: http://localhost:8081/api/v1/  (docs: …/api/v1/overview.php, …/api/v1/docs.php)
```

The local stack runs the real engine on the fixture feed's elements. Those are synthetic orbits, so the passes are computed properly but aren't real satellites' passes. To use the real feed: `GPDATA_FEED_URL=https://… docker compose up --build`.

Without Docker, with the stand-in predict and the fixture satellite list:

```bash
PREDICT_BIN=$PWD/tests/fixtures/fake-predict PREDICT_TLE=$PWD/tests/fixtures/predict.tle \
SATELLITES_FILE=$PWD/tests/fixtures/satellites.json API_INTERNAL_URL=http://127.0.0.1:8081/api/v1 \
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8081 tests/router.php
```

## API documentation

The API serves its own documentation, set up as in satellite-status: [overview](https://predict.amsat.org/api/v1/overview.php), [Swagger UI](https://predict.amsat.org/api/v1/docs.php), the OpenAPI document (`/api/v1/openapi.php`) and a discovery document (`/api/v1/`). The OpenAPI document is generated, never edited by hand:

```bash
composer install       # once: swagger-php (dev only; nothing ships in the images)
# edit api/v1/openapi_spec.php, then:
composer openapi       # writes api/v1/openapi.json; commit both
```

CI fails if `openapi.json` doesn't match its source. Why, and the rest of the setup: [docs/agents/api-docs-convention.md](docs/agents/api-docs-convention.md).

## Testing

```bash
tests/run.sh
```

Starts both apps under PHP's built-in server with the stand-in predict and checks:
- the API's responses and errors
- the arguments predict receives
- rejection of injection attempts
- the feed sync: OMM to TLE conversion against a reference TLE, checksums, skipped records, aborted runs leaving files untouched
- the prediction page, the tracking map and the saved-location cookie
- the footer and the site banner
- that `lib/`, `lang/`, `content/` and `docker/` are never served

Needs PHP 8 with the default extensions, plus GNU `timeout` and `date`.

CI runs on every push and pull request:
- PHP lint, plus a ban on `extract()` and on running programs outside `spp_run()`
- the tests
- a check that the live feed at `GPDATA_FEED_URL` passes the sync, once that variable is set
- a Docker build of both images and a smoke test of them running together, with the feed sync running in the API container
- a smoke test of the real engine in the image: passes and tracks computed from the fixture feed's elements, including satellites past stock PREDICT's 24-satellite limit

## To do: dockerized deployment on azure193

Scope is deliberately limited to running the app in containers with CI/CD. The satellite-status v2 frontend is expected to take over pass prediction and tracking, so this app may be retired after that.

Done (#2):

- [x] `frontend/v1` + `api/v1` layout. No `/track` prefix: pages at `/`, API at `/api/v1/`
- [x] One engine wrapper; dead code removed; all paths and settings from environment variables
- [x] Satellite list and elements synced from the AMSAT GP feed, like satellite-status (replaces tlemgr's job and `objects.php`)
- [x] Site templates (`paths.inc`, `lib/head.inc`, `lib/foot.inc`) and the missing map and grid-square JavaScript replaced with code in this repo
- [x] API documented: [overview](https://predict.amsat.org/api/v1/overview.php), [Swagger UI](https://predict.amsat.org/api/v1/docs.php) and OpenAPI document, as in satellite-status
- [x] predict engine built from source in the API image: stock 2.3.1 plus Joe Fitzgerald's (KM1P) patch, recovered from dallas190 and verified against `predict-ptw8` ([details](api/v1/predict/README.md)). `predict-ptw7` was an earlier build of the same source
- [x] Tests, CI, Dockerfiles, local and production compose files, CD workflow

Items 1–4 were the first deploy (2026-12-01); 5 is the cutover. Still open: 5.

1. **Check the engine against dallas190** (once, any time)
   - [x] Run the same `-p` and `-f` commands (same elements file, time and location) in the container and with `predict-ptw8` on dallas190, and compare the output. Done 2026-12-04 with [`tools/compare-engine.sh`](tools/compare-engine.sh): identical output
2. **amsat-it-infra**
   - [x] DNS: `track` CNAME to `azure193.amsat.org`, proxied, in `terraform/resources/servers/azure193/dns.tf`, like `status`
   - [x] Document the service on azure193: this repo's CD owns `/opt/services/satellite-pass-predictions/`, so the infra deploy must not touch it
3. **Azure, and this repository's settings** (same names and values as satellite-status)
   - [x] Federated credential `satellite-pass-predictions-main` on the `amsat-github-acr-push` app registration (amsat-it-infra `docs/runbooks/add-oidc-repo.md`; the subject includes the org and repo IDs)
   - [x] Variables: `AZURE_ACR_CLIENT_ID`, `AZURE_TENANT_ID`, `AZURE_SUBSCRIPTION_ID`, `AZURE_ACR_NAME`, `HOST_ADDRESS`, `HOST_USER`, plus `GPDATA_FEED_URL` (set). Any that are already organization variables need nothing. Optional: `STORE_URL`
   - [x] Secrets: `HOST_DEPLOY_KEY`, `AZURE_ACR_CLIENT_SECRET`
   - [x] `GPDATA_FEED_URL`
4. **First deploy**
   - [x] CD pushes both images, writes `.env` and the compose file to `/opt/services/satellite-pass-predictions/`, starts the stack, and checks `https://predict.amsat.org/api/v1/health.php` reports this commit (first deploy 2026-12-01, commit 4f12d4a)
   - [x] Check the pages and the API on predict.amsat.org; Uptime Kuma monitor on `https://predict.amsat.org/api/v1/health.php`
5. **Cutover from www.amsat.org/track** (tracked in #11)
   - [ ] Check dallas190's access logs for outside users of `passes.php`, and check they follow redirects
   - [ ] Cloudflare redirect rule: `www.amsat.org/track/*` → `https://predict.amsat.org/${1}` (301), keeping the query string. Old links and API calls keep working: `/track/satloc.php?…` → `/satloc.php?…`, `/track/api/v1/passes.php?…` → `/api/v1/passes.php?…`
   - [ ] Watch for a few days, then disable `/track` on dallas190 and remove its copy, and the `predict-ptw*` binaries and tlemgr steps if nothing else uses them

## Changelog and acknowledgments

Changes are recorded in [CHANGELOG](CHANGELOG), oldest to newest, in the same format as satellite-status: every PR adds an entry at the end, dated with its merge date (see [docs/agents/changelog-convention.md](docs/agents/changelog-convention.md)). People who built and maintained the tool are credited in [ACKNOWLEDGMENTS.md](ACKNOWLEDGMENTS.md). The page footer links to both.

## License

The application is **MIT-licensed**: see [LICENSE](LICENSE). That covers the frontend, the API, the feed sync, tests, workflows and docs.

**Except `api/v1/predict/`**, the predict engine's source: KD2BD's PREDICT 2.3.1, AMSAT's patches to it, and its build script. It stays under the **GNU General Public License, version 2 or later**, like PREDICT itself; see [api/v1/predict/COPYING](api/v1/predict/COPYING).

The two can sit side by side because the application never links to or includes predict's code. It runs predict as a separate program and reads its output, so the GPL covers only the engine. The API image ships both, with the engine's complete source in this repository.

Third-party code: `frontend/v1/lib/Parsedown.php` is MIT-licensed by its authors (`frontend/v1/lib/Parsedown-LICENSE.txt`).

The code was published under GPL-2.0-or-later in its first commits and relicensed to MIT with the agreement of its authors (Emily Clarke, NI1Q; Joe Fitzgerald, KM1P; AMSAT).
