<?php
// The API contract version, MAJOR.MINOR, as in satellite-status. Used as
// the OpenAPI document's info.version (openapi_spec.php) and shown in the
// discovery document and overview.php.
// - MAJOR equals the URL version (/api/v1 -> 1.x). A breaking change means
//   a new /api/vN, not a bump here.
// - MINOR bumps for anything additive: new fields, endpoints, parameters.
//   1.0 was the original API (2020); 1.1 the 2026 additions (lat/lon/alt/
//   count, LOS_time, track.php, health.php, these documents).
// - Bug fixes that don't change responses don't bump it.
// Note every bump in the CHANGELOG entry of the PR that makes it, and
// regenerate openapi.json (composer openapi).

if (!defined('API_VERSION'))
	define('API_VERSION', '1.1');
