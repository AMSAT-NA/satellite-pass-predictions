<?php
// GET /api/v1/ (also /api/)
// Discovery document: where the documentation is, and every endpoint with
// its summary. The endpoint list is read from openapi.json, so documenting
// an endpoint there is all it takes to list it here.
// People: overview.php (documentation) and docs.php (Swagger UI).

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';
require_once __DIR__ . '/lib/version.php';

$spec = spp_openapi();
if ($spec === null)
	spp_error('OpenAPI document unavailable', 503);

$endpoints = array();
foreach ($spec['paths'] as $path => $operations) {
	foreach ((array)$operations as $method => $op) {
		if (!is_array($op) || !in_array($method, array('get', 'post', 'put', 'patch', 'delete'), true))
			continue;
		$endpoints[] = array(
			'method'  => strtoupper($method),
			'path'    => $path,
			'url'     => spp_api_url($path),
			'summary' => $op['summary'] ?? null,
		);
	}
}

spp_json(array(
	'name'      => $spec['info']['title'] ?? 'AMSAT Satellite Pass Predictions API',
	'version'   => API_VERSION,
	'links'     => array(
		'self'      => spp_api_url(),
		'overview'  => spp_api_url('overview.php'),
		'docs'      => spp_api_url('docs.php'),
		'openapi'   => spp_api_url('openapi.php'),
		'health'    => spp_api_url('health.php'),
		'changelog' => 'https://github.com/AMSAT-NA/satellite-pass-predictions/blob/main/CHANGELOG',
	),
	'endpoints' => $endpoints,
));
