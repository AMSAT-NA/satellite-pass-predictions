<?php
// Tests for the API and frontend, run by tests/run.sh against a live
// built-in server with the stand-in predict (tests/fixtures/fake-predict).
// No dependencies: plain PHP, one assertion helper.

$base = getenv('TEST_BASE_URL');
$work = getenv('TEST_WORK');
$log = getenv('FAKE_PREDICT_LOG');
$mode = getenv('FAKE_PREDICT_MODE');
$api = "$base/api/v1";
$web = "$base";

$failures = 0;
$count = 0;
function check($name, $ok, $detail = '')
{
	global $failures, $count;
	++$count;
	if ($ok) { echo "  ok    $name\n"; return; }
	++$failures;
	echo "  FAIL  $name" . ($detail !== '' ? "\n        $detail" : '') . "\n";
}

// HTTP request; returns [status, headers, body].
function req($url, array $post = null, array $cookies = array())
{
	$headers = '';
	if ($cookies) $headers .= 'Cookie: ' . http_build_query($cookies, '', '; ', PHP_QUERY_RFC3986) . "\r\n";
	$opts = array('ignore_errors' => true, 'timeout' => 60, 'header' => $headers);
	if ($post !== null) {
		$opts['method'] = 'POST';
		$opts['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
		$opts['content'] = http_build_query($post);
	}
	$body = file_get_contents($url, false, stream_context_create(array('http' => $opts)));
	$headers = function_exists('http_get_last_response_headers')
		? (http_get_last_response_headers() ?? array())
		: ($http_response_header ?? array());
	preg_match('#^HTTP/\S+\s+(\d{3})#', $headers[0] ?? '', $m);
	return array((int)($m[1] ?? 0), $headers, $body);
}

function calls()
{
	global $log;
	return is_file($log) ? file($log, FILE_IGNORE_NEW_LINES) : array();
}
function reset_calls()
{
	global $log;
	@unlink($log);
}
function q($params)
{
	return '?' . http_build_query($params);
}

echo "API\n";

[$s, , $b] = req("$api/passes.php?objects");
$objects = json_decode($b, true);
check('objects: list of satellites', $s === 200 && ($objects['ISS'] ?? null) === 25544 && count($objects) > 50, "status $s");

reset_calls();
[$s, , $b] = req("$api/passes.php" . q(array('location' => 'FN42', 'object' => 'ISS')));
$p = json_decode($b, true);
check('passes by grid: 10 passes', $s === 200 && is_array($p) && count($p) === 10, "status $s body " . substr($b, 0, 200));
check('passes: original fields and LOS_time',
	isset($p[0]) && array_keys($p[0]) === array('AOS_time', 'pass_duration', 'AOS_azimuth', 'max_elevation', 'max_elev_azimuth', 'LOS_azimuth', 'LOS_time'));
$p0 = $p[0] ?? null;	// for the OpenAPI check below
check('passes: values', isset($p[0]) && $p[0]['pass_duration'] === 'PT00H04M00S' && $p[0]['AOS_azimuth'] == 100 && $p[0]['max_elevation'] == 45
	&& $p[0]['max_elev_azimuth'] == 160 && $p[0]['LOS_azimuth'] == 220 && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $p[0]['AOS_time']), json_encode($p[0] ?? null));
check('passes by grid: predict gets FN42 as 42N 72W', strpos(calls()[0] ?? '', '[-q] [!AMSAT,42.000000,72.000000,0] [-p] [25544U]') !== false, calls()[0] ?? 'no call');

reset_calls();
[$s, , $b] = req("$api/passes.php" . q(array('lat' => '-33.9', 'lon' => '151.2', 'alt' => '50', 'object' => 'SO-50', 'count' => '3')));
check('passes by lat/lon: count=3', $s === 200 && count(json_decode($b, true)) === 3, "status $s");
check('passes by lat/lon: east-positive lon becomes predict west-positive', strpos(calls()[0] ?? '', '[!AMSAT,-33.900000,-151.200000,50] [-p] [27607U]') !== false, calls()[0] ?? 'no call');

reset_calls();
foreach (array(
	'unknown object' => array('location' => 'FN42', 'object' => 'NOPE'),
	'no location'    => array('object' => 'ISS'),
	'bad grid'       => array('location' => 'ZZ99', 'object' => 'ISS'),
	'lat out of range' => array('lat' => '91', 'lon' => '0', 'object' => 'ISS'),
	'shell in lat'   => array('lat' => "1;touch $work/pwned;#", 'lon' => '0', 'object' => 'ISS'),
	'shell in alt'   => array('lat' => '1', 'lon' => '0', 'alt' => "0`touch $work/pwned`", 'object' => 'ISS'),
	'shell in object' => array('location' => 'FN42', 'object' => "ISS;touch $work/pwned"),
) as $name => $params) {
	[$s, , $b] = req("$api/passes.php" . q($params));
	check("passes rejects $name: 400 []", $s === 400 && $b === '[]', "status $s body $b");
}
check('rejected requests never ran predict', calls() === array(), implode("\n", calls()));
check('no injected command ran', !file_exists("$work/pwned"));

[$s, , $b] = req("$api/passes.php");
check('passes with no parameters: 400 []', $s === 400 && $b === '[]', "status $s body $b");

file_put_contents($mode, 'empty');
[$s, , $b] = req("$api/passes.php" . q(array('location' => 'FN42', 'object' => 'ISS')));
check('passes when predict returns nothing: 200 []', $s === 200 && $b === '[]', "status $s body $b");
[$s, , $b] = req("$api/track.php" . q(array('object' => 'ISS')));
check('track when predict returns nothing: 503', $s === 503 && isset(json_decode($b, true)['error']), "status $s");
unlink($mode);

// The next pass only grazes the horizon: it's skipped and the one after is
// returned, also when a single pass is asked for.
file_put_contents($mode, 'graze');
reset_calls();
[$s, , $b] = req("$api/passes.php" . q(array('location' => 'FN42', 'object' => 'ISS', 'count' => '1')));
$p = json_decode($b, true);
check('passes count=1 skips a grazing pass', $s === 200 && is_array($p) && count($p) === 1 && ($p[0]['max_elevation'] ?? 0) == 45 && count(calls()) === 2,
	"status $s body " . substr($b, 0, 200) . ' calls ' . count(calls()));
unlink($mode);

reset_calls();
[$s, , $b] = req("$api/track.php" . q(array('object' => 'ISS')));
$t = json_decode($b, true);
check('track: 180 points', $s === 200 && ($t['object'] ?? '') === 'ISS' && ($t['norad'] ?? 0) === 25544 && count($t['points'] ?? array()) === 180, "status $s");
check('track: predict asked for 180 minutes from now', preg_match('/\[-f\] \[25544U\] \[\d+\] \[\+180m\]/', calls()[0] ?? '') === 1, calls()[0] ?? 'no call');
$pt = $t['points'][100] ?? array();
check('track: west 200 deg becomes east 160', ($pt['lat'] ?? null) == 10 && ($pt['lon'] ?? null) == 160, json_encode($pt));
check('track: west 20 deg becomes east -20', ($t['points'][10]['lon'] ?? null) == -20, json_encode($t['points'][10] ?? null));
[$s, , $b] = req("$api/track.php" . q(array('object' => 'ISS', 'minutes' => '30')));
check('track: minutes=30', count(json_decode($b, true)['points'] ?? array()) === 30);
[$s, , $b] = req("$api/track.php" . q(array('object' => '<x>')));
check('track: unknown object 400', $s === 400);

[$s, , $b] = req("$api/health.php");
$h = json_decode($b, true);
check('health: ok', $s === 200 && ($h['status'] ?? '') === 'ok' && $h['predict'] === true && $h['tle']['readable'] === true && $h['satellites'] > 50, $b);

touch(getenv('PREDICT_TLE'), time() - 100 * 3600);
[$s, , $b] = req("$api/health.php");
check('health: stale TLE reported, still 200', $s === 200 && (json_decode($b, true)['status'] ?? '') === 'stale', $b);
touch(getenv('PREDICT_TLE'));

$down = shell_exec('cd ' . escapeshellarg(dirname(__DIR__) . '/api/v1') . ' && PREDICT_BIN=/nonexistent php -r ' . escapeshellarg('include "health.php";') . ' 2>/dev/null');
check('health: down when predict is missing', (json_decode((string)$down, true)['status'] ?? '') === 'down', (string)$down);

foreach (array('lib/predict.php', 'lib/config.php', 'lib/gpfeed.php', 'docker/bin/feed-sync.php', 'docker/crontab') as $f) {
	[$s] = req("$api/$f");
	check("api/$f not served", $s === 404, "status $s");
}
[$s, , $b] = req("$api/");
check('api index lists endpoints', $s === 200 && strpos($b, 'track.php') !== false);

echo "\nAPI documentation (OpenAPI, Swagger UI, overview, discovery)\n";

[$s, $hdrs, $b] = req("$api/openapi.php");
$spec = json_decode($b, true);
check('openapi.php: OpenAPI 3.0 JSON', $s === 200 && ($spec['openapi'] ?? '') === '3.0.3' && isset($spec['info']['version'], $spec['paths']), "status $s");
require_once dirname(__DIR__) . '/api/v1/lib/version.php';
check('openapi: version is API_VERSION (regenerate with composer openapi after a bump)', ($spec['info']['version'] ?? null) === API_VERSION, ($spec['info']['version'] ?? 'none') . ' vs ' . API_VERSION);
[$s] = req("$api/openapi_spec.php");
check('openapi_spec.php: the source is not served', $s === 404, "status $s");
// Every endpoint script is documented; docs pages and the discovery document aren't endpoints.
$scripts = array_map('basename', glob(dirname(__DIR__) . '/api/v1/*.php'));
$undocumented = array_values(array_diff($scripts, array('index.php', 'docs.php', 'overview.php', 'openapi_spec.php'),
	array_map(function ($p) { return ltrim($p, '/'); }, array_keys($spec['paths'] ?? array()))));
check('openapi: every endpoint script is documented', $undocumented === array(), 'missing: ' . implode(', ', $undocumented));
$missingFile = array_values(array_filter(array_keys($spec['paths'] ?? array()), function ($p) { return !is_file(dirname(__DIR__) . '/api/v1' . $p); }));
check('openapi: every documented path exists', $missingFile === array(), implode(', ', $missingFile));
preg_match_all('#"\$ref":\s*"\#/components/schemas/([^"]+)"#', (string)file_get_contents(dirname(__DIR__) . '/api/v1/openapi.json'), $m);
$badRefs = array_values(array_diff(array_unique($m[1]), array_keys($spec['components']['schemas'] ?? array())));
check('openapi: every $ref resolves', $m[1] && $badRefs === array(), implode(', ', $badRefs));
check('openapi: documents the passes.php parameters', array_column($spec['paths']['/passes.php']['get']['parameters'] ?? array(), 'name') === array('objects', 'object', 'location', 'lat', 'lon', 'alt', 'count'));
check('openapi: Pass fields match the API', array_keys($spec['components']['schemas']['Pass']['properties'] ?? array()) === array_keys($p0 ?? array()), json_encode(array_keys($p0 ?? array())));

[, , $hb] = req("$api/health.php");
check('openapi: Health fields match the API', array_keys($spec['components']['schemas']['Health']['properties'] ?? array()) === array_keys((array)json_decode($hb, true)), substr($hb, 0, 200));
[, , $tb] = req("$api/track.php?object=ISS&minutes=2");
$tj = json_decode($tb, true);
check('openapi: Track fields match the API', array_keys($spec['components']['schemas']['Track']['properties'] ?? array()) === array_keys((array)$tj)
	&& array_keys($spec['components']['schemas']['TrackPoint']['properties'] ?? array()) === array_keys((array)($tj['points'][0] ?? array())), substr($tb, 0, 200));

[$s, , $b] = req("$api/");
$disc = json_decode($b, true);
check('discovery: links to the docs', $s === 200 && ($disc['links']['overview'] ?? '') === "$api/overview.php" && ($disc['links']['docs'] ?? '') === "$api/docs.php"
	&& ($disc['links']['openapi'] ?? '') === "$api/openapi.php", substr($b, 0, 300));
check('discovery: endpoints from the OpenAPI document', count($disc['endpoints'] ?? array()) === count($spec['paths'] ?? array())
	&& ($disc['endpoints'][0]['url'] ?? '') === "$api/passes.php" && ($disc['version'] ?? null) === ($spec['info']['version'] ?? false));
[$s, , $b2] = req("$base/api/");
check('discovery: also at /api/', $s === 200 && json_decode($b2, true) == $disc);

[$s, , $b] = req("$api/docs.php");
check('docs.php: Swagger UI on openapi.php', $s === 200 && strpos($b, 'swagger-ui-bundle.js') !== false && strpos($b, "url: './openapi.php'") !== false);
[$s, , $b] = req("$api/overview.php");
check('overview.php: usage guidelines, endpoints, version', $s === 200 && strpos($b, 'id="usage"') !== false && strpos($b, '/track.php?object=') !== false
	&& strpos($b, 'Version ' . ($spec['info']['version'] ?? '?')) !== false && strpos($b, '<script') === false);

echo "\nFeed sync (GP feed -> satellites.json + predict.tle)\n";

// Runs the real CLI job with its own environment; returns [exit code, JSON result].
function sync_run($feed, $dir)
{
	$job = dirname(__DIR__) . '/api/v1/docker/bin/feed-sync.php';
	$env = 'GPDATA_FEED_URL=' . escapeshellarg($feed) . ' PREDICT_TLE=' . escapeshellarg("$dir/predict.tle")
		. ' SATELLITES_FILE=' . escapeshellarg("$dir/satellites.json");
	exec("$env php " . escapeshellarg($job) . ' 2>&1', $out, $code);
	$res = json_decode(implode("\n", $out), true);
	return array($code, $res['feed_sync'] ?? null);
}
function tle_ok($line, $n)
{
	$sum = 0;
	foreach (str_split(substr($line, 0, 68)) as $c) $sum += ctype_digit($c) ? (int)$c : ($c === '-' ? 1 : 0);
	return strlen($line) === 69 && $line[0] === (string)$n && (int)$line[68] === $sum % 10;
}

$sd = "$work/sync";
mkdir($sd);
$feed = dirname(__DIR__) . '/tests/fixtures/gp-feed.json';
[$code, $res] = sync_run($feed, $sd);
check('sync: ok, 30 satellites, 3 skipped', $code === 0 && ($res['status'] ?? '') === 'ok' && $res['satellites'] === 30 && $res['skipped'] === 3, json_encode($res));
$list = json_decode((string)@file_get_contents("$sd/satellites.json"), true);
check('sync: satellites.json maps names to NORAD numbers', ($list['ISS'] ?? null) === 25544 && count($list) === 30 && !isset($list['LILIUM-4']) && !isset($list['NOELEMENTS-1']));
$tle = file("$sd/predict.tle", FILE_IGNORE_NEW_LINES);
check('sync: predict.tle has 3 lines per satellite', count($tle) === 90);
check('sync: ISS elements match the reference TLE exactly',
	($tle[0] ?? '') === 'ISS'
	&& ($tle[1] ?? '') === '1 25544U 98067A   08264.51782528 -.00002182  00000-0 -11606-4 0  2927'
	&& ($tle[2] ?? '') === '2 25544  51.6416 247.4627 0006703 130.5360 325.0288 15.72125391563537', implode("\n", array_slice($tle, 0, 3)));
$allOk = true;
for ($i = 0; $i + 2 < count($tle); $i += 3)
	$allOk = $allOk && tle_ok($tle[$i + 1], 1) && tle_ok($tle[$i + 2], 2) && substr($tle[$i + 1], 2, 5) === substr($tle[$i + 2], 2, 5);
check('sync: every TLE line is 69 characters with a valid checksum', $allOk);
check('sync: skipped records are named with a reason', ($res['skipped_records'] ?? null) === array(array('LILIUM-4', 'no NORAD_CAT_ID'), array('NOELEMENTS-1', 'no usable orbital elements'), array('AO-07', 'repeated name')), json_encode($res['skipped_records'] ?? null));
check('sync: status file for health.php', (json_decode((string)@file_get_contents("$sd/sync-status.json"), true)['status'] ?? '') === 'ok');

$before = md5_file("$sd/predict.tle") . md5_file("$sd/satellites.json");
file_put_contents("$work/small-feed.json", json_encode(array_slice(json_decode(file_get_contents($feed), true), 0, 5)));
[$code, $res] = sync_run("$work/small-feed.json", $sd);
check('sync: too few usable records aborts', $code === 2 && ($res['status'] ?? '') === 'aborted', json_encode($res));
file_put_contents("$work/names-only.json", json_encode(array_map(fn($r) => array_intersect_key($r, array('AMSAT_NAME' => 1, 'NORAD_CAT_ID' => 1)), json_decode(file_get_contents($feed), true))));
[$code, $res] = sync_run("$work/names-only.json", $sd);
check('sync: a feed without orbital elements aborts with a clear message', $code === 2 && strpos($res['message'] ?? '', 'orbital elements') !== false, json_encode($res));
file_put_contents("$work/bad.json", '{"not": "a list"}');
[$code, $res] = sync_run("$work/bad.json", $sd);
check('sync: not a JSON list aborts', $code === 2 && strpos($res['message'] ?? '', 'JSON list') !== false, json_encode($res));
[$code, $res] = sync_run('http://example.com/feed.json', $sd);
check('sync: plain http:// refused', $code === 2 && strpos($res['message'] ?? '', 'https://') !== false, json_encode($res));
[$code, $res] = sync_run('', $sd);
check('sync: unset GPDATA_FEED_URL aborts', $code === 2 && strpos($res['message'] ?? '', 'not set') !== false, json_encode($res));
check('sync: aborted runs leave the current files untouched', md5_file("$sd/predict.tle") . md5_file("$sd/satellites.json") === $before);
check('sync: aborted run recorded for health.php', (json_decode((string)@file_get_contents("$sd/sync-status.json"), true)['status'] ?? '') === 'aborted');

$tles = shell_exec('cd ' . escapeshellarg(dirname(__DIR__) . '/api/v1') . ' && PREDICT_TLE=' . escapeshellarg("$sd/predict.tle")
	. ' SATELLITES_FILE=' . escapeshellarg("$sd/satellites.json") . ' PREDICT_BIN=' . escapeshellarg(getenv('PREDICT_BIN'))
	. ' php -r ' . escapeshellarg('include "health.php";') . ' 2>/dev/null');
$h = json_decode((string)$tles, true);
check('health reports the last sync', ($h['feed_sync']['status'] ?? '') === 'aborted' && $h['satellites'] === 30, (string)$tles);

echo "\nFrontend\n";

[$s, , $b] = req("$web/");
check('form renders', $s === 200 && strpos($b, '<select name="satellite">') !== false);
check('ISS is the first satellite', preg_match('/<select name="satellite">\s*<option value="ISS"/', $b) === 1);
check('count offers 10 to 50', substr_count($b, '<option value="') - 2 >= 41 && strpos($b, '<option value="50"') !== false);
check('TLE date shown', preg_match('/\d{4} [A-Z][a-z]{2} \d{1,2} \d\d:\d\d:\d\d UTC/', $b) === 1);
check('classic layout: masthead, title and favicon', strpos($b, 'class="box masthead') !== false && strpos($b, '<title>AMSAT - AMSAT Online Satellite Pass Predictions</title>') !== false
	&& strpos($b, '<link rel="icon" href="favicon.ico?v=0123456">') !== false);
check('store link points to the AMSAT shop', strpos($b, 'https://www.amsat.org/shop/') !== false);

reset_calls();
[$s, $hdrs, $b] = req("$web/index.php", array('doPredict' => ' Predict ', 'satellite' => 'ISS', 'lat' => '42.36', 'latdir' => ' ',
	'lng' => '71.06', 'longdir' => ' ', 'ele' => '20', 'count' => '12', 'saveme' => '1'));
check('prediction: 12 rows', substr_count($b, '<tr><td>') === 12, "status $s");
check('prediction: row contents', preg_match('#<tr><td>\d\d \w{3} \d\d</td><td>\d\d:\d\d:\d\d</td><td>00:04:00</td><td>100</td><td>45</td><td>160</td><td>220</td><td>\d\d:\d\d:\d\d</td></tr>#', $b) === 1);
check('prediction: predict gets 42.36N 71.06W 20 m', strpos(calls()[0] ?? '', '[!AMSAT,42.360000,71.060000,20] [-p] [25544U]') !== false, calls()[0] ?? 'no call');
$cookie = '';
foreach ($hdrs as $hd) if (stripos($hd, 'Set-Cookie: position=') === 0) $cookie = $hd;
check('prediction: location saved in cookie', strpos(urldecode($cookie), '42.36') !== false, $cookie);
check('prediction: link to tracking map', strpos($b, 'satloc.php?lang=en&amp;satellite=ISS') !== false);

reset_calls();
req("$web/index.php", array('doPredict' => '1', 'satellite' => 'SO-50', 'lat' => '33.9', 'latdir' => '-', 'lng' => '151.2', 'longdir' => '-', 'ele' => '5'));
check('prediction south/east: predict gets -33.9, -151.2', strpos(calls()[0] ?? '', '[!AMSAT,-33.900000,-151.200000,5]') !== false, calls()[0] ?? 'no call');

reset_calls();
[$s, , $b] = req("$web/index.php", array('doPredict' => '1', 'satellite' => 'ISS', 'lat' => "1;touch $work/pwned;#", 'lng' => '70', 'ele' => '0'));
check('prediction with bad latitude: no predict call, no command', calls() === array() && !file_exists("$work/pwned"), implode("\n", calls()));
check('prediction with bad latitude: "no results" message', strpos($b, 'No Results Predicted') !== false);

[$s, , $b] = req("$web/index.php", array('doPredict' => '1', 'satellite' => 'NOT-A-SAT', 'lat' => '1', 'lng' => '1'));
check('prediction for unknown satellite: "no results"', strpos($b, 'No Results Predicted') !== false && strpos($b, 'NOT-A-SAT') === false);

[, , $b] = req("$web/index.php" . q(array('loc' => '"><script>alert(1)</script>')));
check('XSS via loc blocked', strpos($b, '<script>alert(1)') === false);
[, , $b] = req("$web/index.php" . q(array('lang' => 'en"><script>alert(2)</script>')));
check('XSS via lang blocked', strpos($b, 'alert(2)') === false);
[, , $b] = req("$web/index.php" . q(array('lang' => '../../api/v1/lib/config')));
check('lang outside the allow-list falls back to English', strpos($b, 'Show Predictions for') !== false);
[, , $b] = req("$web/index.php" . q(array('lang' => 'es')));
check('Spanish strings', strpos($b, 'Predicci&oacute;n') !== false || strpos($b, 'Predicción') !== false);

[, , $b] = req("$web/index.php", null, array('position' => ' , 42.36,  , 71.06, 20'));
check('saved location fills the form', strpos($b, 'name="lat" size="10" value="42.36"') !== false && strpos($b, 'checked') !== false);

[$s, , $b] = req("$web/satloc.php" . q(array('satellite' => 'AO-91')));
preg_match('/var SPP_TRACK = (\{.*?\});/s', $b, $m);
$d = json_decode($m[1] ?? 'null', true);
check('tracking map: points for the chosen satellite', $s === 200 && ($d['satellite'] ?? '') === 'AO-91' && count($d['points'] ?? array()) > 50, "status $s");
check('tracking map: first point at 0N 0E is pixel 361,181', ($d['points'][0]['x'] ?? null) == 361 && ($d['points'][0]['y'] ?? null) == 181, json_encode($d['points'][0] ?? null));
check('tracking map: no QTH without the cookie', array_key_exists('qth', $d ?? array()) && $d['qth'] === null);
[, , $b] = req("$web/satloc.php" . q(array('satellite' => 'ISS')), null, array('position' => ' , 42.36,  , 71.06, 20'));
preg_match('/var SPP_TRACK = (\{.*?\});/s', $b, $m);
$d = json_decode($m[1] ?? 'null', true);
check('tracking map: QTH from cookie', abs(($d['qth']['x'] ?? 0) - 219.88) < 0.01 && abs(($d['qth']['y'] ?? 0) - 97.28) < 0.01, json_encode($d['qth'] ?? null));
[, , $b] = req("$web/satloc.php" . q(array('satellite' => '<script>alert(3)</script>')));
check('tracking map: unknown satellite falls back to ISS, not reflected', strpos($b, 'alert(3)') === false && strpos($b, 'Current Position of ISS') !== false);

file_put_contents($mode, 'empty');
[, , $b] = req("$web/satloc.php");
check('tracking map: engine offline message', strpos($b, 'prediction engine is currently offline') !== false);
[, , $b] = req("$web/index.php", array('doPredict' => '1', 'satellite' => 'ISS', 'lat' => '42', 'lng' => '71'));
check('prediction: engine returns nothing -> "no results"', strpos($b, 'No Results Predicted') !== false);
unlink($mode);

echo "\nFooter and banner\n";

[, , $b] = req("$web/");
check('footer: copyright, Support AMSAT, support address', strpos($b, 'Copyright&copy; The Radio Amateur Satellite Corporation 2004-' . gmdate('Y') . ' - All Rights Reserved') !== false
	&& strpos($b, 'amsat-general-fund-donations') !== false && strpos($b, 'webmaster@amsat.org') !== false);
check('footer: no bug-report link', strpos($b, 'Report a bug') === false && strpos($b, '/issues') === false);
check('assets: versioned by the deployed commit (no stale CSS from the cache)', strpos($b, 'href="assets/style.css?v=0123456"') !== false
	&& strpos($b, 'href="favicon.ico?v=0123456"') !== false && strpos($b, 'src="assets/predict.js?v=0123456"') !== false);
[, , $sl] = req("$web/satloc.php");
check('assets: tracking page script and map versioned', strpos($sl, 'src="assets/track.js?v=0123456"') !== false && strpos($sl, 'src="assets/trackMap.jpg?v=0123456"') !== false);
check('footer: deploy date and short commit', strpos($b, 'Last updated 11/29/2026 12:34 UTC (commit 0123456)') !== false);
check('footer: Acknowledgments, API and Changelog links', strpos($b, '/blob/main/ACKNOWLEDGMENTS.md') !== false
	&& strpos($b, 'href="/api/v1/overview.php"') !== false && strpos($b, '/blob/main/CHANGELOG') !== false);
check('no banner without banner.md', strpos($b, 'site-banner') === false);
[, , $b] = req("$web/banner.php");
check('banner.php without banner.md: empty document', strpos($b, '<body></body>') !== false);

$banner = getenv('BANNER_FILE');
file_put_contents($banner, "**Heads up:** moving soon. [Details](https://www.amsat.org/x)\n\n<b>unclosed <i>tags");
[, , $b] = req("$web/satloc.php?satellite=ISS");
check('banner frame on the tracking page', strpos($b, '<iframe id="site-banner"') !== false);
[, , $b] = req("$web/");
check('banner frame on the prediction page', strpos($b, '<iframe id="site-banner"') !== false);
[$s, , $b] = req("$web/banner.php");
check('banner.php renders the Markdown', $s === 200 && strpos($b, '<strong>Heads up:</strong>') !== false);
check('banner links open in a new tab', preg_match('#<a href="https://www.amsat.org/x" target="_blank" rel="noopener">Details</a>#', $b) === 1, $b);
check('banner tags are balanced', substr_count($b, '<b>') === substr_count($b, '</b>') && substr_count($b, '<i>') === substr_count($b, '</i>'));
check('banner reports its height to the page', strpos($b, 'spp-banner') !== false);
file_put_contents($banner, "  \n");
[, , $b] = req("$web/");
check('empty banner.md means no banner', strpos($b, 'site-banner') === false);
unlink($banner);

foreach (array('lib/bootstrap.php', 'lang/en.php', 'lib/Parsedown.php', 'content/banner.md.example') as $f) {
	[$s] = req("$web/$f");
	check("frontend/$f not served", $s === 404, "status $s");
}
foreach (array('assets/track.js', 'assets/predict.js', 'assets/style.css', 'assets/trackMap.jpg', 'favicon.ico') as $f) {
	[$s] = req("$web/$f");
	check("$f served", $s === 200, "status $s");
}

echo "\n$count checks, $failures failed\n";
exit($failures ? 1 : 0);
