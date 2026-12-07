---
type: Convention
title: API Documentation Is Generated
description: Every AMSAT API documents itself the same way (overview, Swagger UI, OpenAPI document, discovery document), and its OpenAPI document is generated from annotated source by swagger-php, never edited by hand. Why, and how to change it.
tags: [api, openapi, swagger, documentation, process, agents]
timestamp: 2026-12-07T00:00:00Z
---

# API Documentation Is Generated

This is the setup satellite-status established, and the one every AMSAT
app with an API should follow, including ones migrated later. A client
or a person should find the same things at the same URLs on any AMSAT
API.

## What each API serves

| URL | What | Source |
|---|---|---|
| `/api/v1/overview.php` | Documentation for people: base URLs, usage guidelines, endpoints with examples, errors, compatibility, acknowledgments | `api/v1/overview.php` (prose, written by hand) |
| `/api/v1/docs.php` | Swagger UI, loaded from the `swagger-ui-dist` package on unpkg | `api/v1/docs.php` |
| `/api/v1/openapi.php` | The OpenAPI 3.0 document | `api/v1/openapi.json`, **generated** |
| `/api/v1/` (and `/api/` here) | JSON discovery document: name, version, links to the above, and every endpoint | built at request time from `openapi.json` |

The page footer's "API" link goes to the overview, and ACKNOWLEDGMENTS
links the overview and the Swagger UI.

## The rule: generate the OpenAPI document, never hand-edit it

`api/v1/openapi.json` is generated from `api/v1/openapi_spec.php` (PHP
attributes) by [swagger-php](https://github.com/zircote/swagger-php),
and the generated file is committed. To change the API contract:

1. Edit `api/v1/openapi_spec.php`.
2. Run `composer openapi` (`composer install` first).
3. Commit both files in the same PR as the endpoint change.

CI regenerates the document and **fails if the committed copy differs**.
If you can't run Composer (an agent's sandbox without network access,
say), push anyway: the failing `openapi` job uploads the generated
`openapi.json`, and `composer.lock` if there isn't one yet, as the
`openapi-generated` artifact. Commit those files unchanged. If the
artifact can't be downloaded either, the job also prints both files to its
log as a base64 tarball between `BEGIN-OPENAPI-GENERATED` and
`END-OPENAPI-GENERATED`; the job shows the command to decode it.

### Why it must be generated

- **One source of truth.** The contract lives in one annotated file, in
  the code, instead of a large JSON file nobody reads closely. The
  discovery document, the Swagger UI and client generators all read the
  generated file, so they always agree.
- **Hand edits drift, and nothing notices.** A hand-edited spec looks
  right in review even after it stops matching the code: a renamed field,
  a new parameter, a changed default. Regenerating in CI turns that drift
  into a failed check.
- **Generated output is stable.** The generator fixes key order and
  formatting, so diffs show real contract changes only. satellite-status
  added its freshness check after a PR (#57) committed an `openapi.json`
  written without swagger-php: same content, different key order, and a
  noisy diff that hid what changed.
- **The same tooling everywhere.** Every AMSAT PHP API uses the same
  generator, Composer script and CI job. Someone who has changed one API's
  docs can change another's, and the checks behave the same.

### What the generator can't check

swagger-php checks the document is well formed, not that it matches what
the endpoints return. So:

- **Tests compare the document with real responses.** Here, `tests/tests.php`
  checks that every endpoint script is documented, every documented path
  exists, every `$ref` resolves, and the documented fields of passes,
  tracks and health match what the API returns. Keep those checks when
  adding endpoints.
- **`overview.php` is prose, kept in step by hand.** Update it in the same
  PR as `openapi_spec.php`.

## Versioning

`API_VERSION` (`api/v1/lib/version.php`) is `MAJOR.MINOR`, as in
satellite-status. MAJOR equals the URL version; a breaking change means a
new `/api/vN/`, not a bump. MINOR bumps for anything additive (fields,
parameters, endpoints). The generated document's `info.version` comes
from it, so a bump means regenerating. Note every bump in the CHANGELOG.

## Licensing when copying between repos

satellite-status is Apache-2.0. Don't copy its code into a repository
or folder whose license can't take Apache-2.0 code: here, `api/v1/predict/`
is GPL-2.0-or-later (the rest of the app is MIT, but was GPL when the
documentation was written). Follow the structure and URLs, and write the
code yourself. Swagger UI is loaded from a CDN at
run time, not copied in, so it needs nothing.
