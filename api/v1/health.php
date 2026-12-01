<?php
// GET /api/v1/health.php
// 200 {"status":"ok"} when predict, the TLE file and the satellite list are
// usable; "stale" (still 200) when the TLE file is older than
// TLE_MAX_AGE_HOURS; 503 {"status":"down"} when anything is missing.
// Also reports the last GP feed sync (written by lib/gpfeed.php).

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';
require_once __DIR__ . '/lib/satellites.php';

$predict = is_file(PREDICT_BIN) && is_executable(PREDICT_BIN);
$tleTime = is_readable(PREDICT_TLE) ? filemtime(PREDICT_TLE) : false;
$satellites = spp_satellites();
$sync = @json_decode((string)@file_get_contents(dirname(PREDICT_TLE) . '/sync-status.json'), true);

$status = 'ok';
if (!$predict || $tleTime === false || !$satellites)
	$status = 'down';
elseif (time() - $tleTime > TLE_MAX_AGE_HOURS * 3600)
	$status = 'stale';

spp_json(array(
	'status'     => $status,
	'predict'    => $predict,
	'tle'        => array(
		'readable'  => $tleTime !== false,
		'updated'   => $tleTime === false ? null : spp_iso($tleTime),
		'age_hours' => $tleTime === false ? null : round((time() - $tleTime) / 3600, 1),
	),
	'satellites' => $satellites ? count($satellites) : 0,
	'feed_sync'  => is_array($sync) ? $sync : null,	// last GP feed sync, if any
	'version'    => spp_env('APP_COMMIT_SHA', 'dev'),
), $status === 'down' ? 503 : 200);
