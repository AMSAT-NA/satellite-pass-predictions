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

// Absolute URL of a path under /api/v1/ on the host serving this request,
// for the discovery document. Behind Traefik and Cloudflare the request
// arrives over HTTP, so the scheme comes from X-Forwarded-Proto. The host
// is checked so a forged Host header can't put arbitrary text in links.
function spp_api_url($path = '')
{
	$host = (string)($_SERVER['HTTP_HOST'] ?? '');
	if (!preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?$/', $host))
		$host = 'predict.amsat.org';
	$proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
	if ($proto !== 'http' && $proto !== 'https')
		$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	return $proto . '://' . $host . '/api/v1/' . ltrim($path, '/');
}

// The OpenAPI document (openapi.json, generated from openapi_spec.php), decoded, or null.
function spp_openapi()
{
	$spec = @json_decode((string)@file_get_contents(__DIR__ . '/../openapi.json'), true);
	return (is_array($spec) && isset($spec['paths']) && is_array($spec['paths'])) ? $spec : null;
}
