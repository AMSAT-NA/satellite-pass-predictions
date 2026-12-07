<?php
// GET /api/v1/openapi.php
// The OpenAPI 3.0 document for this API (openapi.json), as used by the
// Swagger UI at docs.php. openapi.json is generated from openapi_spec.php
// by swagger-php (composer openapi) and committed; CI checks it's current.

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';

$spec = spp_openapi();
if ($spec === null)
	spp_error('OpenAPI document unavailable', 503);

header('Access-Control-Allow-Origin: *');
spp_json($spec);
