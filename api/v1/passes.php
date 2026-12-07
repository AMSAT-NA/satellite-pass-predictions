<?php
// GET /api/v1/passes.php
//   ?objects                                  satellite list (name -> NORAD number)
//   ?object=<name>&location=<grid>             next passes over a Maidenhead locator
//   ?object=<name>&lat=<deg>&lon=<deg>[&alt=<m>]  next passes over a point (east-positive lon)
//   optional &count=1..50 (default 10)
// Documented in overview.php and openapi.json. Errors keep the original response body "[]" so existing
// clients that only check the body behave as before; the status code tells
// them apart (400 bad request, 503 engine or data unavailable).

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';
require_once __DIR__ . '/lib/input.php';
require_once __DIR__ . '/lib/satellites.php';
require_once __DIR__ . '/lib/predict.php';
require_once __DIR__ . '/lib/maidenhead.php';

$satellites = spp_satellites();
if ($satellites === null)
	spp_json(array(), 503);

if (spp_has_param('objects'))
	spp_json($satellites);

$object = spp_sat(spp_param('object'), $satellites);
$count = spp_int(spp_param('count'), 1, 50, 10);
$alt = spp_float(spp_param('alt', '0'), -500, 9000);

$latN = $lonW = null;
$location = spp_grid(spp_param('location'));
if ($location !== null) {
	[$lat, $latdir, $lon, $londir] = get_grid_square($location);
	$latN = ($latdir === '-') ? -$lat : $lat;
	$lonW = ($londir === '-') ? -$lon : $lon;
} else {
	$latN = spp_float(spp_param('lat'), -90, 90);
	$lonE = spp_float(spp_param('lon'), -180, 180);
	if ($lonE !== null) $lonW = 0.0 - $lonE;
}

if ($object === null || $latN === null || $lonW === null || $alt === null)
	spp_json(array(), 400);

$passes = spp_predict_passes($satellites[$object], $latN, $lonW, $alt, $count);

$out = array();
foreach (($passes ?: array()) as $p) {
	$dur = $p['los'] - $p['aos'];
	$h = floor($dur / 3600);
	$m = floor(($dur - $h * 3600) / 60);
	$out[] = array(
		'AOS_time'         => spp_iso($p['aos']),
		'pass_duration'    => sprintf('PT%02dH%02dM%02dS', $h, $m, $dur % 60),
		'AOS_azimuth'      => $p['aos_az'],
		'max_elevation'    => $p['max_el'],
		'max_elev_azimuth' => $p['max_el_az'],
		'LOS_azimuth'      => $p['los_az'],
		'LOS_time'         => spp_iso($p['los']),
	);
}
spp_json($out);
