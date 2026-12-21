<?php
// Runs the predict engine and parses its output. The only place predict is
// called; every call goes through spp_run().
//
// predict conventions: latitude north-positive, longitude WEST-positive.
// The API speaks east-positive; conversion happens in the endpoints.

if (defined('SPP_PREDICT')) return;
define('SPP_PREDICT', 1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/input.php';

// predict looks up satellites by catalogue number with this suffix.
function spp_predict_id($norad)
{
	return (int)$norad . 'U';
}

// Split one predict output line into fields, as the original code did.
function spp_predict_fields($line)
{
	$line = str_replace('  ', ' ', $line);
	$line = str_replace('  ', ' ', $line);
	return explode(',', str_replace(' ', ',', $line));
}

// Upcoming passes over an observer.
//   $latN   latitude, north-positive degrees (-90..90)
//   $lonW   longitude, WEST-positive degrees (-180..180)
//   $altM   altitude in metres
//   $count  number of passes wanted (1..50)
// Returns a list of passes, each:
//   aos, los        Unix times of acquisition and loss of signal
//   aos_az, los_az  azimuths at AOS and LOS (degrees)
//   max_el          maximum elevation (degrees)
//   max_el_az       azimuth at maximum elevation (degrees)
// or false when predict returns nothing usable.
function spp_predict_passes($norad, $latN, $lonW, $altM, $count)
{
	$count = spp_int($count, 1, 50, 10);
	$qth = sprintf('!AMSAT,%.6F,%.6F,%d', $latN, $lonW, (int)round($altM));
	$id = spp_predict_id($norad);

	$passes = array();
	$start = time();
	// Grazing passes (peak below 1 degree) are skipped and don't count, but
	// stop after this many so a satellite that never rises can't loop forever.
	// Not tied to $count: with count=1 a single grazer would return nothing.
	$failsafe = 20;
	while ($count--) {
		$results = spp_run(array(PREDICT_BIN, '-t', PREDICT_TLE, '-q', $qth, '-p', $id, $start), PREDICT_TIMEOUT);
		if ($results === false)
			return false;

		$results = str_replace('HOME is null or short<br>', '', $results);
		$tag = substr($results, 0, (int)strpos($results, ' '));
		$validAfter = time() - (3600 * 48);	// a sane first timestamp, not an error message

		if (strlen($results) === 0 || !($validAfter < $tag)) {
			break;
		}

		$lines = explode("\n", $results);
		array_pop($lines);	// trailing newline
		$rows = array();
		foreach ($lines as $l)
			$rows[] = spp_predict_fields($l);

		$total = count($rows) - 1;
		$maxel = 0;
		for ($i = 1; $i < count($rows) - 1; ++$i) {
			if (($rows[$i][4] > $rows[$i - 1][4]) && $rows[$i][4] > 0)
				$maxel = $i;
		}
		$aAOS = $rows[0];
		$aTCA = $rows[$maxel];
		$aLOS = $rows[$total];

		if ($aTCA[4] > 0) {
			$passes[] = array(
				'aos'       => strtotime($aAOS[2] . ' ' . $aAOS[3] . ' GMT'),
				'los'       => strtotime($aLOS[2] . ' ' . $aLOS[3] . ' GMT'),
				'aos_az'    => round($aAOS[5]),
				'max_el'    => round($aTCA[4]),
				'max_el_az' => round($aTCA[5]),
				'los_az'    => round($aLOS[5]),
			);
		} else {
			++$count;	// a pass that never rises doesn't count
			if (--$failsafe == 0)
				break;
		}
		$start = $aLOS[0] + 600;	// look for the next pass 10 minutes after this one
	}

	return count($passes) > 0 ? $passes : false;
}

// Sub-satellite points from now, one per minute.
// Returns a list of [time (Unix), lat (north-positive), lon (EAST-positive)],
// or false when predict returns nothing.
function spp_predict_track($norad, $minutes)
{
	$minutes = spp_int($minutes, 1, 1800, 180);
	// "+<n>m" makes predict print one line per minute; a bare "+<n>" means
	// seconds and prints one line per second (what the old tracking page asked
	// for: 10,800 lines for 3 hours).
	$results = spp_run(array(PREDICT_BIN, '-t', PREDICT_TLE, '-q', '!AMSAT,37,122,200,', '-f', spp_predict_id($norad), time(), '+' . $minutes . 'm'), PREDICT_TIMEOUT);
	if ($results === false || $results === '')
		return false;

	$points = array();
	foreach (explode("\n", $results) as $line) {
		if ($line === '') continue;
		$f = spp_predict_fields($line);
		if (!isset($f[8]) || !is_numeric($f[0]) || !is_numeric($f[7]) || !is_numeric($f[8])) continue;
		$lonW = (float)$f[8];
		if ($lonW > 180) $lonW -= 360;
		$points[] = array('time' => (int)$f[0], 'lat' => (float)$f[7], 'lon' => 0.0 - $lonW);
	}
	return count($points) > 0 ? $points : false;
}
