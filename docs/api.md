# Satellite pass predictions API, v1

Base URL: `https://<sub-domain>/api/v1/`. The sub-domain is still to be chosen. Until the cutover the API is at `https://www.amsat.org/track/api/v1/`; after it, Cloudflare redirects `www.amsat.org/track/*` to the new host without the `/track` prefix, so `…/track/api/v1/passes.php?…` keeps working.

All endpoints are `GET` (`POST` form fields work too). No authentication. Responses are JSON unless noted. Times are UTC, ISO 8601 (`2026-11-29T14:05:00Z`). Angles are degrees.

| Endpoint | Returns |
|---|---|
| [`passes.php?objects`](#list-satellites) | Satellite names and NORAD numbers |
| [`passes.php?object=…&location=…`](#upcoming-passes) | Upcoming passes over a location |
| [`track.php?object=…`](#ground-track) | Ground track (sub-satellite points) |
| [`health.php`](#health) | Engine and data status |
| [`index.php`](#usage-text) | Plain-text usage summary |

Predictions come from KD2BD's PREDICT using elements from the AMSAT GP feed, refreshed twice a day. They are for planning contacts, not precise scientific analysis.

---

## List satellites

```
GET passes.php?objects
```

The parameter needs no value. Returns an object mapping each satellite name to its NORAD catalogue number. Use these names as `object` in the other endpoints.

```json
{"AO-07": 7530, "UO-11": 14781, "ISS": 25544, "SO-50": 27607, "AO-91": 43017}
```

`?objects` takes precedence over every other parameter.

## Upcoming passes

```
GET passes.php?object=ISS&location=FN42
GET passes.php?object=ISS&lat=42.36&lon=-71.06&alt=20&count=5
```

| Parameter | Required | Meaning |
|---|---|---|
| `object` | yes | Satellite name from [`?objects`](#list-satellites) (exact, case-sensitive) |
| `location` | one of `location` or `lat`+`lon` | Maidenhead locator, 2, 4 or 6 characters (`FN`, `FN42`, `FN42ab`). The south-west corner of the square is used |
| `lat` | | Latitude, -90 to 90, north positive |
| `lon` | | Longitude, -180 to 180, **east positive** (Boston is `-71.06`) |
| `alt` | no | Observer altitude in metres, -500 to 9000. Default `0` |
| `count` | no | Number of passes, 1 to 50. Default `10` |

When both `location` and `lat`/`lon` are given, `location` is used.

Returns a list of passes, earliest first:

```json
[
  {
    "AOS_time": "2026-11-29T14:05:00Z",
    "pass_duration": "PT00H10M24S",
    "AOS_azimuth": 212,
    "max_elevation": 38,
    "max_elev_azimuth": 140,
    "LOS_azimuth": 61,
    "LOS_time": "2026-11-29T14:15:24Z"
  }
]
```

| Field | Meaning |
|---|---|
| `AOS_time` | Acquisition of signal: the satellite rises above the horizon |
| `pass_duration` | ISO 8601 duration from AOS to LOS |
| `AOS_azimuth` | Azimuth at AOS |
| `max_elevation` | Highest elevation during the pass |
| `max_elev_azimuth` | Azimuth at the highest elevation |
| `LOS_azimuth` | Azimuth at loss of signal |
| `LOS_time` | Loss of signal: the satellite sets (added 2026; equals `AOS_time` + `pass_duration`) |

Passes whose maximum elevation is 0° are skipped.

**Errors.** For compatibility with clients written against the original API, error responses keep the body `[]`. Use the status code to tell them apart:

| Status | Body | When |
|---|---|---|
| `200` | list of passes | Success |
| `200` | `[]` | Valid request, but no passes were predicted |
| `400` | `[]` | Missing or invalid parameter (unknown `object`, bad locator, out-of-range number, no location) |
| `503` | `[]` | The satellite list is unavailable |

## Ground track

```
GET track.php?object=ISS
GET track.php?object=AO-91&minutes=600
```

| Parameter | Required | Meaning |
|---|---|---|
| `object` | yes | Satellite name from [`?objects`](#list-satellites) |
| `minutes` | no | How far ahead, 1 to 1800. Default `180` |

Returns the sub-satellite point (the point on Earth directly below the satellite) once a minute, from now until `minutes` from now (inclusive, so 181 points for the default):

```json
{
  "object": "ISS",
  "norad": 25544,
  "points": [
    {"time": "2026-11-29T14:00:00Z", "timestamp": 1795960800, "lat": 41, "lon": -64}
  ]
}
```

`lat` is north positive and `lon` east positive, in whole degrees (predict's precision for tracks); `timestamp` is Unix seconds.

| Status | Body |
|---|---|
| `400` | `{"error": "…"}` unknown or missing `object` |
| `503` | `{"error": "…"}` the engine returned no data, or the satellite list is unavailable |

## Health

```
GET health.php
```

```json
{
  "status": "ok",
  "predict": true,
  "tle": {"readable": true, "updated": "2026-11-29T12:18:00Z", "age_hours": 1.7},
  "satellites": 94,
  "feed_sync": {"status": "ok", "time": "2026-11-29T12:41:02Z", "satellites": 94, "skipped": 2, "message": ""},
  "version": "3f1c2ab…"
}
```

| `status` | HTTP | Meaning |
|---|---|---|
| `ok` | 200 | The engine, elements and satellite list are all available |
| `stale` | 200 | Working, but the Keplerian elements are older than the configured limit (default 72 hours) |
| `down` | 503 | The engine, the elements file or the satellite list is missing |

`feed_sync` is the last refresh of the satellite list and elements from the AMSAT GP feed: `ok`, or `aborted` with the reason in `message`. An aborted run keeps the previous files. It's `null` before the first run. `version` is the deployed git commit.

## Usage text

`index.php` (and `/api/`) returns a plain-text summary of the endpoints above.

---

## Changes from the original API

The two original calls (`?objects` and `?location=…&object=…`) return the same data as before. Additions:

- `lat`, `lon`, `alt` and `count` parameters on `passes.php`.
- `LOS_time` field on each pass.
- `track.php` and `health.php`.
- Status codes: invalid requests now return `400` (body still `[]`). Before the 2026 rewrite they returned `200 []`, or crashed on PHP 8.

Suggestions: open an issue at <https://github.com/AMSAT-NA/satellite-pass-predictions/issues>, or email webmaster@amsat.org.
