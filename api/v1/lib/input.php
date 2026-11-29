<?php
// Request validation and safe process execution.
//
// Rules for this app (from the Nov 2026 security fix):
//  - Never extract() request or cookie data. Read each field with spp_param().
//  - Every value that reaches the predict command line goes through a
//    validator here AND spp_run(), which escapes every argument.

if (defined('SPP_INPUT')) return;
define('SPP_INPUT', 1);

// One request field as a trimmed string (POST wins over GET). Arrays rejected.
function spp_param($name, $default = null)
{
	foreach (array($_POST, $_GET) as $src) {
		if (isset($src[$name]) && is_string($src[$name]))
			return trim($src[$name]);
	}
	return $default;
}

function spp_has_param($name)
{
	return array_key_exists($name, $_GET) || array_key_exists($name, $_POST);
}

// Decimal number within [min, max]: digits with optional sign and fraction.
// Internally computed floats/ints are accepted as-is. Null when invalid.
function spp_float($raw, $min, $max)
{
	if ($raw === null || $raw === '') return null;
	if (is_float($raw) || is_int($raw)) {
		$v = (float)$raw;
		if (!is_finite($v)) return null;
	} elseif (is_string($raw) && preg_match('/^[+-]?\d{1,5}(\.\d{1,10})?$/', $raw)) {
		$v = (float)$raw;
	} else {
		return null;
	}
	return ($v < $min || $v > $max) ? null : $v;
}

function spp_int($raw, $min, $max, $default)
{
	if (is_int($raw)) $v = $raw;
	elseif (is_string($raw) && preg_match('/^\d{1,6}$/', $raw)) $v = (int)$raw;
	else return $default;
	return ($v < $min || $v > $max) ? $default : $v;
}

// Maidenhead locator: 2, 4 or 6 characters (e.g. FN42, FN42ab).
function spp_grid($raw)
{
	return (is_string($raw) && preg_match('/^[A-Ra-r]{2}(\d{2}([A-Xa-x]{2})?)?$/', $raw)) ? $raw : null;
}

// Satellite names must be keys of the satellite list.
function spp_sat($raw, array $satellites)
{
	return (is_string($raw) && array_key_exists($raw, $satellites)) ? $raw : null;
}

// Run a program without a shell-injectable command line: every argument is
// escaped, stderr is discarded, and "timeout" bounds the run.
// Returns stdout, or false if the process could not be started.
function spp_run(array $argv, $seconds)
{
	$cmd = 'timeout -s 9 ' . (int)$seconds . 's';
	foreach ($argv as $arg)
		$cmd .= ' ' . escapeshellarg((string)$arg);

	$ph = popen($cmd . ' 2>/dev/null', 'r');
	if ($ph === false) return false;
	$out = stream_get_contents($ph);
	pclose($ph);
	return ($out === false) ? '' : $out;
}
