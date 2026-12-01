<?php
// Satellite list and Keplerian elements from the AMSAT GP feed, the same
// feed AMSAT-NA/satellite-status reads (GPDATA_FEED_URL, a JSON list of GP
// records). One run writes both files predict needs:
//   SATELLITES_FILE  {"AMSAT_NAME": NORAD_CAT_ID, ...}
//   PREDICT_TLE      name / line 1 / line 2 for each satellite
// Records carry their elements either as OMM fields (EPOCH, MEAN_MOTION,
// ...) or as TLE_LINE1/TLE_LINE2; both are accepted.
//
// Rules (following satellite-status's gpdata-sync):
//   - The feed is read and validated in full before anything is written.
//     Unreadable, not a JSON list, or too few usable records: abort, keep
//     the current files.
//   - Files are replaced atomically (write a temp file, then rename).
//   - Records without a name, a NORAD number or usable elements are skipped
//     and counted; a repeated name keeps its first record.

if (defined('SPP_GPFEED')) return;
define('SPP_GPFEED', 1);

require_once __DIR__ . '/config.php';

// Fewer usable records than this means a truncated or placeholder feed.
const SPP_FEED_MIN_RECORDS = 20;
const SPP_FEED_TIMEOUT = 30;

final class SppFeedException extends RuntimeException
{
}

function spp_feed_url()
{
	return trim((string)getenv('GPDATA_FEED_URL'));
}

// Read and decode the feed: an https:// URL, or a local file (tests, dev).
function spp_feed_fetch($location)
{
	$isHttps = stripos($location, 'https://') === 0;
	if ($location === '')
		throw new SppFeedException('GPDATA_FEED_URL is not set.');
	if (!$isHttps && preg_match('#^[a-z][a-z0-9+.-]*://#i', $location) === 1)
		throw new SppFeedException('Feed location must be an https:// URL or a local file path.');

	$ctx = stream_context_create(array('http' => array(
		'timeout' => SPP_FEED_TIMEOUT,
		'ignore_errors' => true,
		'header' => "User-Agent: AMSAT-satellite-pass-predictions-feed-sync\r\n",
	)));
	$body = @file_get_contents($location, false, $ctx);

	if ($isHttps) {
		$headers = function_exists('http_get_last_response_headers')
			? (http_get_last_response_headers() ?? array())
			: ($http_response_header ?? array());
		$status = $headers[0] ?? '';
		if (preg_match('#^HTTP/\S+\s+(\d{3})#', $status, $m) !== 1 || $m[1] !== '200')
			throw new SppFeedException('Feed request failed: ' . ($status !== '' ? $status : 'no response'));
	}
	if ($body === false || $body === '')
		throw new SppFeedException('Feed could not be read.');

	$data = json_decode($body, true);
	if (!is_array($data) || ($data !== array() && array_keys($data) !== range(0, count($data) - 1)))
		throw new SppFeedException('Feed is not a JSON list of records.');
	return $data;
}

// ---- TLE formatting --------------------------------------------------------

function spp_tle_checksum($line)
{
	$sum = 0;
	foreach (str_split(substr($line, 0, 68)) as $c) {
		if (ctype_digit($c)) $sum += (int)$c;
		elseif ($c === '-') $sum += 1;
	}
	return $sum % 10;
}

// A line as it would appear in a TLE file: 69 characters, valid checksum.
function spp_tle_line_ok($line, $n)
{
	return is_string($line) && strlen($line) === 69 && $line[0] === (string)$n
		&& ctype_digit($line[68]) && (int)$line[68] === spp_tle_checksum($line);
}

// Value in the TLE "assumed decimal point" exponent form, 8 characters:
// -0.11606e-4 -> "-11606-4", 0 -> " 00000-0".
function spp_tle_exp($v)
{
	$v = (float)$v;
	if ($v == 0.0) return ' 00000-0';
	$sign = $v < 0 ? '-' : ' ';
	$a = abs($v);
	$e = (int)floor(log10($a)) + 1;
	$mant = (int)round($a / pow(10, $e) * 100000);
	if ($mant >= 100000) { $mant = 10000; ++$e; }
	if ($e < -9 || $e > 9) return null;
	return $sign . sprintf('%05d', $mant) . ($e < 0 ? '-' : '+') . abs($e);
}

// First derivative of mean motion as in TLE columns 34-43: " .00010000".
function spp_tle_ndot($v)
{
	$v = (float)$v;
	if (abs($v) >= 1) return null;
	return ($v < 0 ? '-' : ' ') . substr(sprintf('%.8f', abs($v)), 1);
}

// "2026-11-08T00:15:15.305184" -> "26312.01059381" (YYDDD.DDDDDDDD).
function spp_tle_epoch($iso)
{
	if (!is_string($iso) || !preg_match('/^(\d{4})-(\d\d)-(\d\d)T(\d\d):(\d\d):(\d\d(?:\.\d+)?)Z?$/', $iso, $m))
		return null;
	$year = (int)$m[1];
	$day = (int)gmdate('z', gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], $year)) + 1;
	$value = round($day + ((int)$m[4] * 3600 + (int)$m[5] * 60 + (float)$m[6]) / 86400, 8);
	$daysInYear = (int)gmdate('L', gmmktime(0, 0, 0, 1, 1, $year)) ? 366 : 365;
	if ($value >= $daysInYear + 1) {	// rounded past the last day: day 1 of next year
		$value -= $daysInYear;
		++$year;
	}
	$s = sprintf('%02d%012.8f', $year % 100, $value);
	return strlen($s) === 14 ? $s : null;
}

// TLE lines 1 and 2 for one feed record, or null if it can't be built.
function spp_record_tle(array $r, $norad)
{
	if (isset($r['TLE_LINE1'], $r['TLE_LINE2'])) {
		$l1 = rtrim((string)$r['TLE_LINE1']);
		$l2 = rtrim((string)$r['TLE_LINE2']);
		return (spp_tle_line_ok($l1, 1) && spp_tle_line_ok($l2, 2)) ? array($l1, $l2) : null;
	}

	foreach (array('EPOCH', 'MEAN_MOTION', 'ECCENTRICITY', 'INCLINATION', 'RA_OF_ASC_NODE', 'ARG_OF_PERICENTER', 'MEAN_ANOMALY') as $k)
		if (!isset($r[$k])) return null;
	foreach (array('MEAN_MOTION', 'ECCENTRICITY', 'INCLINATION', 'RA_OF_ASC_NODE', 'ARG_OF_PERICENTER', 'MEAN_ANOMALY',
			'BSTAR', 'MEAN_MOTION_DOT', 'MEAN_MOTION_DDOT', 'ELEMENT_SET_NO', 'REV_AT_EPOCH') as $k)
		if (isset($r[$k]) && !is_numeric($r[$k])) return null;
	if ($norad > 99999) return null;	// doesn't fit the 5-digit TLE field

	$epoch = spp_tle_epoch($r['EPOCH']);
	$ndot = spp_tle_ndot($r['MEAN_MOTION_DOT'] ?? 0);
	$ddot = spp_tle_exp($r['MEAN_MOTION_DDOT'] ?? 0);
	$bstar = spp_tle_exp($r['BSTAR'] ?? 0);
	$ecc = (float)$r['ECCENTRICITY'];
	if ($epoch === null || $ndot === null || $ddot === null || $bstar === null || $ecc < 0 || $ecc >= 1)
		return null;

	// International designator: "1998-067A" -> "98067A"
	$intl = '';
	if (isset($r['OBJECT_ID']) && preg_match('/^\d{2}(\d{2})-(\d{3})([A-Z]{1,3})$/', (string)$r['OBJECT_ID'], $m))
		$intl = $m[1] . $m[2] . $m[3];

	// Classification is always U: predict looks satellites up as "<NORAD>U".
	$l1 = sprintf('1 %05dU %-8s %s %s %s %s %d %4d',
		$norad, $intl, $epoch, $ndot, $ddot, $bstar, (int)($r['EPHEMERIS_TYPE'] ?? 0) % 10, (int)($r['ELEMENT_SET_NO'] ?? 999) % 10000);
	$l2 = sprintf('2 %05d %8.4f %8.4f %07d %8.4f %8.4f %11.8f%5d',
		$norad, (float)$r['INCLINATION'], (float)$r['RA_OF_ASC_NODE'], (int)round($ecc * 1e7),
		(float)$r['ARG_OF_PERICENTER'], (float)$r['MEAN_ANOMALY'], (float)$r['MEAN_MOTION'], (int)($r['REV_AT_EPOCH'] ?? 0) % 100000);
	if (strlen($l1) !== 68 || strlen($l2) !== 68)
		return null;
	return array($l1 . spp_tle_checksum($l1), $l2 . spp_tle_checksum($l2));
}

// ---- sync ------------------------------------------------------------------

// Build both files from the feed's records. Returns
// array(satellites => [name => norad], tle => text, skipped => n,
//       skipped_records => [[name, reason], ...]).
function spp_feed_build(array $records)
{
	$satellites = array();
	$tle = '';
	$skippedRecords = array();
	foreach ($records as $i => $r) {
		$name = is_array($r) ? ($r['AMSAT_NAME'] ?? null) : null;
		$norad = is_array($r) ? ($r['NORAD_CAT_ID'] ?? null) : null;
		$label = is_string($name) ? substr(trim($name), 0, 64) : "record $i";
		$reason = null;
		if (!is_string($name) || ($name = trim($name)) === '' || strlen($name) > 64 || preg_match('/[\x00-\x1F\x7F]/', $name))
			$reason = 'no usable AMSAT_NAME';
		elseif (!is_int($norad) || $norad <= 0)
			$reason = 'no NORAD_CAT_ID';
		elseif (isset($satellites[$name]))
			$reason = 'repeated name';
		elseif ($norad > 99999)
			$reason = 'NORAD_CAT_ID too large for a TLE';
		if ($reason === null) {
			$lines = spp_record_tle($r, $norad);
			if ($lines === null) $reason = 'no usable orbital elements';
		}
		if ($reason !== null) {
			$skippedRecords[] = array($label, $reason);
			continue;
		}
		$satellites[$name] = $norad;
		$tle .= substr($name, 0, 24) . "\n" . $lines[0] . "\n" . $lines[1] . "\n";
	}
	return array('satellites' => $satellites, 'tle' => $tle, 'skipped' => count($skippedRecords), 'skipped_records' => $skippedRecords);
}

function spp_write_atomic($path, $content)
{
	$dir = dirname($path);
	$tmp = @tempnam($dir, '.sync-');
	if ($tmp === false || @file_put_contents($tmp, $content) !== strlen($content)) {
		if ($tmp !== false) @unlink($tmp);
		throw new SppFeedException("Cannot write to $dir.");
	}
	@chmod($tmp, 0644);
	if (!@rename($tmp, $path)) {
		@unlink($tmp);
		throw new SppFeedException("Cannot replace $path.");
	}
}

// One sync run. Never throws; returns a result array, which is also written
// next to the TLE file as sync-status.json for health.php.
function spp_feed_sync($location = null, $tlePath = PREDICT_TLE, $satPath = SATELLITES_FILE)
{
	$location = $location ?? spp_feed_url();
	$result = array('status' => 'error', 'time' => gmdate('Y-m-d\TH:i:s\Z'), 'satellites' => 0, 'skipped' => 0, 'skipped_records' => array(), 'message' => '');
	try {
		$records = spp_feed_fetch($location);
		$built = spp_feed_build($records);
		$result['satellites'] = count($built['satellites']);
		$result['skipped'] = $built['skipped'];
		$result['skipped_records'] = array_slice($built['skipped_records'], 0, 50);
		if (count($built['satellites']) < SPP_FEED_MIN_RECORDS)
			throw new SppFeedException('Only ' . count($built['satellites']) . ' of ' . count($records)
				. ' feed records have a name, a NORAD number and orbital elements (need ' . SPP_FEED_MIN_RECORDS . ').');
		spp_write_atomic($tlePath, $built['tle']);
		spp_write_atomic($satPath, json_encode($built['satellites'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
		$result['status'] = 'ok';
	} catch (SppFeedException $e) {
		$result['status'] = 'aborted';
		$result['message'] = $e->getMessage();
	}
	@file_put_contents(dirname($tlePath) . '/sync-status.json', json_encode($result, JSON_UNESCAPED_SLASHES) . "\n");
	return $result;
}
