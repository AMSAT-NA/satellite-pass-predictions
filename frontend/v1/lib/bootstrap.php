<?php
// Frontend bootstrap: configuration, input helpers, API client, layout.
// The frontend never runs predict; it reads everything through the API.

if (defined('SPP_FRONTEND')) return;
define('SPP_FRONTEND', 1);

date_default_timezone_set('UTC');

function spp_env($name, $default)
{
	$v = getenv($name);
	return ($v === false || $v === '') ? $default : $v;
}

// Where this container reaches the API (inside the compose network).
define('API_INTERNAL_URL', rtrim(spp_env('API_INTERNAL_URL', 'http://api/api/v1'), '/'));
// Link for "full featured tracking software".
define('STORE_URL', spp_env('STORE_URL', 'https://www.amsat.org'));
// Domain for the saved-location cookie; empty means this host only.
define('COOKIE_DOMAIN', spp_env('COOKIE_DOMAIN', ''));
// Seconds to wait for the API (up to 50 predict runs for a long prediction).
define('API_TIMEOUT', (int)spp_env('API_TIMEOUT', '120'));

// Languages with a strings file in lang/. Add new ones here.
const SPP_LANGS = array('en', 'es');

// ---- input -------------------------------------------------------------

// Never extract() request data: read each field with spp_param().
function spp_param($name, $default = null)
{
	foreach (array($_POST, $_GET) as $src) {
		if (isset($src[$name]) && is_string($src[$name]))
			return trim($src[$name]);
	}
	return $default;
}

function spp_h($s)
{
	return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function spp_lang($raw)
{
	return in_array($raw, SPP_LANGS, true) ? $raw : 'en';
}

function spp_float($raw, $min, $max)
{
	if ($raw === null || $raw === '') return null;
	if (!is_string($raw) || !preg_match('/^[+-]?\d{1,5}(\.\d{1,10})?$/', $raw)) return null;
	$v = (float)$raw;
	return ($v < $min || $v > $max) ? null : $v;
}

function spp_int($raw, $min, $max, $default)
{
	if (!is_string($raw) || !preg_match('/^\d{1,6}$/', $raw)) return $default;
	$v = (int)$raw;
	return ($v < $min || $v > $max) ? $default : $v;
}

// Hemisphere selector from the form: "-" (South / East) or anything else.
function spp_dir($raw)
{
	return (is_string($raw) && trim($raw) === '-') ? '-' : '';
}

// Apply the hemisphere selector to a magnitude. The form encodes North and
// West as positive, which is predict's convention.
function spp_signed($dir, $value, $limit)
{
	$v = spp_float($value, -$limit, $limit);
	if ($v === null) return null;
	return (spp_dir($dir) === '-') ? -abs($v) : $v;
}

function spp_grid($raw)
{
	return (is_string($raw) && preg_match('/^[A-Ra-r]{2}(\d{2}([A-Xa-x]{2})?)?$/', $raw)) ? $raw : null;
}

// ---- API client --------------------------------------------------------

// GET an API endpoint; returns the decoded JSON body, or null on any error.
function spp_api($endpoint, array $query = array(), &$status = null)
{
	$url = API_INTERNAL_URL . '/' . $endpoint . ($query ? '?' . http_build_query($query) : '');
	$ctx = stream_context_create(array('http' => array(
		'timeout' => API_TIMEOUT,
		'ignore_errors' => true,
		'header' => "Accept: application/json\r\n",
	)));
	$body = @file_get_contents($url, false, $ctx);
	$status = 0;
	// http_get_last_response_headers() is PHP 8.4+; $http_response_header is deprecated from 8.5.
	$headers = function_exists('http_get_last_response_headers')
		? (http_get_last_response_headers() ?? array())
		: ($http_response_header ?? array());
	if (isset($headers[0]) && preg_match('#^HTTP/\S+\s+(\d{3})#', $headers[0], $m))
		$status = (int)$m[1];
	if ($body === false || $status === 0) return null;
	$data = json_decode($body, true);
	return is_array($data) ? $data : null;
}

// Satellite names for the drop-downs: ISS first, then OSCAR-numbered
// spacecraft (XX-nn), then everything else, each group sorted (K6VUG, 2015).
function spp_satellite_names(array $norads)
{
	$iss = $oscar = $other = array();
	foreach (array_keys($norads) as $sat) {
		$sat = (string)$sat;
		if (strpos($sat, '-') === 2 && is_numeric(substr($sat, 3, 1))) $oscar[] = $sat;
		elseif ($sat === 'ISS') $iss[] = $sat;
		else $other[] = $sat;
	}
	sort($oscar); sort($other);
	return array_merge($iss, $oscar, $other);
}

// ---- layout ------------------------------------------------------------

function spp_head($title)
{
	header('Content-Type: text/html; charset=utf-8');
	echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n"
		. "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
		. '<title>' . spp_h(strip_tags($title)) . " | AMSAT</title>\n"
		. "<link rel=\"stylesheet\" href=\"assets/style.css\">\n"
		. "</head>\n<body>\n"
		. "<header class=\"site\"><a href=\"https://www.amsat.org/\">AMSAT</a> &middot; <a href=\"index.php\">Pass Predictions</a> &middot; <a href=\"satloc.php\">Satellite Tracking</a></header>\n<main>\n";
}

function spp_foot()
{
	echo "\n</main>\n<footer class=\"site\">AMSAT satellite pass predictions &middot; "
		. "<a href=\"https://github.com/AMSAT-NA/satellite-pass-predictions\">Source and bug reports</a></footer>\n</body>\n</html>\n";
}
