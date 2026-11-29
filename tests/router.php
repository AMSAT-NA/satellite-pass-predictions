<?php
// Router for PHP's built-in server: serves the frontend at /track/ and the
// API at /track/api/v1/, the same URLs the containers use.
//   php -S 127.0.0.1:8081 tests/router.php

$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/track/api/v1/(.*)$#', $path, $m)) { $dir = "$root/api/v1"; $rel = $m[1]; }
elseif ($path === '/track/api/' || $path === '/track/api/index.php') { $dir = "$root/api/v1"; $rel = 'index.php'; }
elseif (preg_match('#^/track/(.*)$#', $path, $m)) { $dir = "$root/frontend/v1"; $rel = $m[1]; }
else { http_response_code(404); exit; }
if ($rel === '') $rel = 'index.php';
$file = "$dir/$rel";

// Same denials as the Apache config in the images.
if (strpos($rel, '..') !== false || preg_match('#(^|/)(lib|data|lang|docker)(/|$)#', $rel) || !is_file($file)) {
	http_response_code(404);
	exit;
}

if (substr($file, -4) === '.php') {
	$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $path;
	chdir(dirname($file));
	require $file;
	return true;
}
$types = array('css' => 'text/css', 'js' => 'text/javascript', 'jpg' => 'image/jpeg', 'gif' => 'image/gif');
header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
readfile($file);
return true;
