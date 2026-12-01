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
// Site banner, edited on the server (see content/banner.md.example).
define('BANNER_FILE', spp_env('BANNER_FILE', __DIR__ . '/../content/banner.md'));
// Set by CD at deploy time; absent in local dev, so both are optional.
define('APP_COMMIT_SHA', spp_env('APP_COMMIT_SHA', ''));
define('APP_DEPLOYED_AT', spp_env('APP_DEPLOYED_AT', ''));
// Where the footer's Acknowledgments / API / Changelog links point.
define('REPO_URL', 'https://github.com/AMSAT-NA/satellite-pass-predictions');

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

// ---- banner ------------------------------------------------------------

// The banner's Markdown, or null when there's no banner (file missing or empty).
function spp_banner_text()
{
	if (!is_file(BANNER_FILE)) return null;
	$md = @file_get_contents(BANNER_FILE);
	return ($md === false || trim($md) === '') ? null : $md;
}

// The banner frame for the top of a page; nothing when there's no banner.
// The frame reports its height by postMessage; only messages from that
// frame are trusted.
function spp_banner_embed()
{
	if (spp_banner_text() === null) return '';
	return '<iframe id="site-banner" class="banner" src="banner.php" title="Site announcement" scrolling="no"></iframe>' . "\n"
		. '<script>(function(){var f=document.getElementById("site-banner");addEventListener("message",function(e){'
		. 'if(!f||e.source!==f.contentWindow)return;'
		. 'if(e.data&&e.data.source==="spp-banner"&&typeof e.data.height==="number")f.style.height=e.data.height+"px";});})();</script>' . "\n";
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
		. "<header class=\"site\"><a href=\"https://www.amsat.org/\">AMSAT</a> &middot; <a href=\"index.php\">Pass Predictions</a> &middot; <a href=\"satloc.php\">Satellite Tracking</a></header>\n<main>\n"
		. spp_banner_embed();
}

// Footer, as on satellite-status: copyright, Support AMSAT, the support
// address, deploy date and commit, and the Acknowledgments / API /
// Changelog links (each in a new tab).
function spp_foot()
{
	$deployed = '';
	if (APP_COMMIT_SHA !== '' && APP_DEPLOYED_AT !== '' && ($t = strtotime(APP_DEPLOYED_AT)) !== false)
		$deployed = 'Last updated ' . spp_h(gmdate('m/d/Y H:i', $t)) . ' UTC (commit ' . spp_h(substr(APP_COMMIT_SHA, 0, 7)) . ') &middot; ';
	$link = function ($href, $text) {
		return '<a href="' . spp_h($href) . '" target="_blank" rel="noopener">' . $text . '</a>';
	};
	echo "\n</main>\n<footer class=\"site\">\n"
		. "<p>&copy; Radio Amateur Satellite Corporation (AMSAT)</p>\n"
		. '<p><a class="support" href="https://www.amsat.org/donations/amsat-general-fund-donations/" target="_blank" rel="noopener">Support AMSAT</a></p>' . "\n"
		. "<p>Questions? E-mail support at: webmaster@amsat.org</p>\n"
		. '<p class="meta">' . $deployed
		. $link(REPO_URL . '/blob/main/ACKNOWLEDGMENTS.md', 'Acknowledgments') . ' &middot; '
		. $link(REPO_URL . '/blob/main/docs/api.md', 'API') . ' &middot; '
		. $link(REPO_URL . '/blob/main/CHANGELOG', 'Changelog') . "</p>\n"
		. "</footer>\n</body>\n</html>\n";
}
