<?php
// GET /api/v1/track.php?object=<name>[&minutes=1..1800]
// Sub-satellite points from now, one per minute (default 180 minutes).
// Documented in overview.php and openapi.json.

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';
require_once __DIR__ . '/lib/input.php';
require_once __DIR__ . '/lib/satellites.php';
require_once __DIR__ . '/lib/predict.php';

$satellites = spp_satellites();
if ($satellites === null)
	spp_error('satellite list unavailable', 503);

$object = spp_sat(spp_param('object'), $satellites);
if ($object === null)
	spp_error('unknown or missing object; see passes.php?objects for names', 400);

$minutes = spp_int(spp_param('minutes'), 1, 1800, 180);
$track = spp_predict_track($satellites[$object], $minutes);
if ($track === false)
	spp_error('prediction engine returned no data', 503);

$points = array();
foreach ($track as $p)
	$points[] = array('time' => spp_iso($p['time']), 'timestamp' => $p['time'], 'lat' => $p['lat'], 'lon' => $p['lon']);

spp_json(array('object' => $object, 'norad' => $satellites[$object], 'points' => $points));
