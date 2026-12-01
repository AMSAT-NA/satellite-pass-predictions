<?php
// API configuration. Every setting comes from an environment variable with
// a default; see the README's Configuration section.

if (defined('SPP_API_CONFIG')) return;
define('SPP_API_CONFIG', 1);

function spp_env($name, $default)
{
	$v = getenv($name);
	return ($v === false || $v === '') ? $default : $v;
}

// AMSAT build of KD2BD's PREDICT that accepts an inline location
// (-q '!name,lat,lon,alt'). Stock predict does not.
define('PREDICT_BIN', spp_env('PREDICT_BIN', '/usr/local/bin/predict-ptw'));

// Two-line elements predict reads (-t). Written by the feed sync.
define('PREDICT_TLE', spp_env('PREDICT_TLE', '/data/predict.tle'));

// Satellite name -> NORAD catalogue number, as JSON. Written with
// PREDICT_TLE by the feed sync (lib/gpfeed.php) from GPDATA_FEED_URL.
define('SATELLITES_FILE', spp_env('SATELLITES_FILE', '/data/satellites.json'));

// Seconds before a predict run is killed (predict sometimes spins at 100% CPU).
define('PREDICT_TIMEOUT', (int)spp_env('PREDICT_TIMEOUT', '2'));

// Health check reports "stale" when the TLE file is older than this.
define('TLE_MAX_AGE_HOURS', (int)spp_env('TLE_MAX_AGE_HOURS', '72'));

date_default_timezone_set('UTC');
