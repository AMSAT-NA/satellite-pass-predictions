<?php
// Input validation and output escaping for /track.
//
// Rules for this app (Nov 2026 security fix):
//  - Never extract() request or cookie data. Read each field with trk_param().
//  - Every value that reaches the predict command line goes through a
//    validator here AND trk_run(), which escapes every argument.
//  - Every value echoed into HTML or JavaScript goes through trk_h().

if (defined('TRK_SAFE_INPUT')) return;
define('TRK_SAFE_INPUT', 1);

// Languages with a strings file in this directory. Add new ones here.
const TRK_LANGS = array('en', 'es');

// Read one request field as a trimmed string (POST wins over GET, as the
// old extract($_GET); extract($_POST) order did). Arrays are rejected.
function trk_param($name, $default = null)
{
	foreach (array($_POST, $_GET) as $src) {
		if (isset($src[$name]) && is_string($src[$name]))
			return trim($src[$name]);
	}
	return $default;
}

function trk_h($s)
{
	return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function trk_lang($raw)
{
	return in_array($raw, TRK_LANGS, true) ? $raw : 'en';
}

// Decimal degrees or metres: digits with an optional sign and fraction only.
// Returns a float, or null when the value is missing or invalid.
function trk_float($raw, $min, $max)
{
	if ($raw === null || $raw === '') return null;
	if (is_float($raw) || is_int($raw)) {
		$v = (float)$raw;	// computed internally (e.g. from a grid square)
		if (!is_finite($v)) return null;
	} elseif (is_string($raw) && preg_match('/^[+-]?\d{1,5}(\.\d{1,10})?$/', $raw)) {
		$v = (float)$raw;
	} else {
		return null;
	}
	return ($v < $min || $v > $max) ? null : $v;
}

function trk_int($raw, $min, $max, $default)
{
	if (is_int($raw)) $v = $raw;
	elseif (is_string($raw) && preg_match('/^\d{1,6}$/', $raw)) $v = (int)$raw;
	else return $default;
	return ($v < $min || $v > $max) ? $default : $v;
}

// Hemisphere selector from the form: "-" (South / East) or anything else.
function trk_dir($raw)
{
	return (is_string($raw) && trim($raw) === '-') ? '-' : '';
}

// Apply the hemisphere selector to a magnitude. predict uses North and
// West as positive, which is what the form's " " / "-" options encode.
function trk_signed($dir, $value, $limit)
{
	$v = trk_float($value, -$limit, $limit);
	if ($v === null) return null;
	return (trk_dir($dir) === '-') ? -abs($v) : $v;
}

// Satellite names must be keys of the fixed list in objects.php.
function trk_sat($raw, $objects)
{
	return (is_string($raw) && array_key_exists($raw, $objects)) ? $raw : null;
}

// Maidenhead locator: 2, 4 or 6 characters (e.g. FN42, FN42ab).
function trk_grid($raw)
{
	return (is_string($raw) && preg_match('/^[A-Ra-r]{2}(\d{2}([A-Xa-x]{2})?)?$/', $raw)) ? $raw : null;
}

// Run predict without a shell-injectable command line. Every argument is
// escaped; stderr is discarded; "timeout" bounds the run.
function trk_run(array $argv, $seconds = 2)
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
