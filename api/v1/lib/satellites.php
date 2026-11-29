<?php
// The satellite list: name -> NORAD catalogue number.

if (defined('SPP_SATELLITES')) return;
define('SPP_SATELLITES', 1);

require_once __DIR__ . '/config.php';

// Returns the list, or null if the file is missing or malformed. Only
// entries with a printable name and a positive integer number are kept.
function spp_satellites()
{
	static $cache = null;
	if ($cache !== null) return $cache;

	$raw = @file_get_contents(SATELLITES_FILE);
	if ($raw === false) return null;
	$data = json_decode($raw, true);
	if (!is_array($data)) return null;

	$list = array();
	foreach ($data as $name => $norad) {
		if (!is_string($name) || $name === '' || strlen($name) > 64 || preg_match('/[\x00-\x1F\x7F]/', $name)) continue;
		if (!is_int($norad) || $norad <= 0 || $norad > 999999) continue;
		$list[$name] = $norad;
	}
	return $cache = $list;
}
