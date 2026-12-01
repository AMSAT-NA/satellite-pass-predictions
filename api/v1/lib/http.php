<?php
// JSON responses.

if (defined('SPP_HTTP')) return;
define('SPP_HTTP', 1);

function spp_json($data, $status = 200)
{
	http_response_code($status);
	header('Content-Type: application/json');
	header('Cache-Control: no-store');
	echo json_encode($data, JSON_UNESCAPED_SLASHES);
	exit;
}

function spp_error($message, $status)
{
	spp_json(array('error' => $message), $status);
}

function spp_iso($unix)
{
	return gmdate('Y-m-d\TH:i:s\Z', (int)$unix);
}
