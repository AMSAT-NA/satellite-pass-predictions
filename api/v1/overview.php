<?php
// GET /api/v1/overview.php
// The API documentation for people: usage guidelines, endpoints, response
// shapes, and compatibility with the original API. The machine-readable
// contract is generated from openapi_spec.php (Swagger UI at docs.php);
// keep the two in step.

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/http.php';
require_once __DIR__ . '/lib/version.php';

$version = API_VERSION;
$base = rtrim(spp_api_url(), '/');
$repo = 'https://github.com/AMSAT-NA/satellite-pass-predictions';
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
// An example request: link plus its text, relative to the API root.
$ex = function ($path) use ($h, $base) {
	return '<a href="' . $h("$base/$path") . '"><code>' . $h($path) . '</code></a>';
};

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AMSAT Satellite Pass Predictions API</title>
<link rel="icon" href="/favicon.ico">
<style>
	body { margin: 0; background: #ccf; font: 14px/1.5 Verdana, Arial, sans-serif; color: #222; }
	main { max-width: 900px; margin: 0 auto; padding: 8px 28px 32px; background: #fff; border-left: 1px solid #99c; border-right: 1px solid #99c; }
	h1 { color: #191970; font-size: 22px; margin: 18px 0 4px; }
	h2 { color: #191970; font-size: 18px; margin-top: 32px; padding-bottom: 3px; border-bottom: 2px solid #ccf; }
	h3 { color: #191970; font-size: 15px; margin: 22px 0 6px; }
	a { color: #00c; }
	code { font: 13px Menlo, Consolas, monospace; background: #f1f1f8; padding: 1px 4px; border-radius: 3px; }
	pre { background: #f1f1f8; border: 1px solid #dde; padding: 10px 12px; overflow-x: auto; }
	pre code { background: none; padding: 0; }
	table { border-collapse: collapse; margin: 8px 0 12px; width: 100%; }
	th, td { border: 1px solid #ccd; padding: 4px 8px; text-align: left; vertical-align: top; }
	th { background: #eef; }
	.lead { font-size: 15px; }
	.method { display: inline-block; min-width: 38px; margin-right: 8px; padding: 0 6px; border-radius: 3px; background: #191970; color: #fff; font-size: 12px; text-align: center; }
	.note { border-left: 4px solid #191970; background: #f6f6fc; padding: 8px 12px; }
	nav.links { margin: 10px 0 0; font-size: 13px; }
	nav.links a { margin-right: 14px; }
</style>
</head>
<body>
<main>
<nav class="links">
	<a href="/">Pass predictions</a>
	<a href="./docs.php">Swagger UI</a>
	<a href="<?= $h("$repo/blob/main/CHANGELOG") ?>">Changelog</a>
	<a href="<?= $h("$repo/blob/main/ACKNOWLEDGMENTS.md") ?>">Acknowledgments</a>
</nav>

<h1>AMSAT Satellite Pass Predictions API</h1>
<p class="lead">
	Version <?= $h($version) ?> lists the satellites AMSAT tracks, predicts upcoming passes over any location,
	and gives a satellite's ground track. Responses are JSON, times are UTC, and angles are degrees.
	No sign-up or key is needed.
</p>

<h2>Base URLs</h2>
<table>
	<tr><th>Purpose</th><th>URL</th></tr>
	<tr><td>API root (discovery document)</td><td><a href="<?= $h("$base/") ?>"><code><?= $h("$base/") ?></code></a></td></tr>
	<tr><td>Swagger UI</td><td><a href="./docs.php"><code><?= $h("$base/docs.php") ?></code></a></td></tr>
	<tr><td>OpenAPI 3.0 document</td><td><a href="./openapi.php"><code><?= $h("$base/openapi.php") ?></code></a></td></tr>
	<tr><td>Health</td><td><a href="./health.php"><code><?= $h("$base/health.php") ?></code></a></td></tr>
	<tr><td>Usage guidelines</td><td><a href="#usage">Read before building on this API</a></td></tr>
</table>
<p>
	The API was at <code>https://www.amsat.org/track/api/v1/</code>. Since 2026-12-17, that address redirects here
	(301, same path without <code>/track</code>, query string kept), so existing clients keep working if they follow redirects.
</p>

<h2 id="usage">Usage guidelines</h2>
<p>The API is free to use, for apps, scripts and websites. AMSAT's volunteers run it, so please:</p>

<h3 id="identify">Identify your client</h3>
<p>
	Send a <code>User-Agent</code> that names your app and gives a way to reach you, for example
	<code>MyTracker/2.1 (+https://example.org; you@example.org)</code>. If something goes wrong, we would rather
	contact you than block an anonymous client.
</p>

<h3 id="caching">Cache, don't poll</h3>
<p>
	Predictions only change when the orbital elements are refreshed, twice a day (about 00:11 and 12:11 UTC, shortly after AMSAT publishes new elements).
	Between refreshes the same request gives the same answer, so:
</p>
<ul>
	<li>Fetch passes for a location and satellite at most once an hour, and keep them until the passes have happened.</li>
	<li>For a live map, fetch <code>track.php</code> once and interpolate between its one-minute points, as the tracking page does.
		Fetch it again when you near its end, not every few seconds.</li>
	<li>Fetch the satellite list (<code>passes.php?objects</code>) at most once a day.</li>
</ul>

<h3 id="accuracy">Accuracy</h3>
<p>
	Predictions are computed by KD2BD's PREDICT (SGP4/SDP4) from AMSAT's daily elements. They are for planning contacts,
	not precise scientific analysis. Expect small differences from other trackers, and larger ones for newly launched
	satellites or ones whose orbits are changing quickly. Pass times are whole seconds; angles and track positions are whole degrees.
</p>

<h3 id="satellites">Satellite names</h3>
<p>
	Use the names from <code>passes.php?objects</code> as <code>object</code>, exactly, including case
	(<code>ISS</code>, <code>SO-50</code>, <code>AO-91</code>). The list comes from AMSAT's
	orbital elements feed and changes when satellites
	are launched, renamed or decay. Satellites without a NORAD catalog number, or with one above 99999 (which
	the two-line element format can't hold), aren't listed yet; <code>health.php</code> lists what was skipped and why.
</p>

<h3 id="coordinates">Coordinates</h3>
<p>
	The API uses the usual signs: latitude north positive, longitude <strong>east positive</strong> (Boston is
	<code>lat=42.36&amp;lon=-71.06</code>). A Maidenhead locator works instead (<code>location=FN42</code>).
</p>

<h3 id="license">Source code and data</h3>
<p>
	The code is open source: <a href="<?= $h($repo) ?>">AMSAT-NA/satellite-pass-predictions</a>; see its LICENSE.
	When you publish predictions from this API, please credit AMSAT, for example
	&ldquo;Pass predictions: AMSAT (predict.amsat.org)&rdquo;.
</p>

<h3 id="changes">Stability and versioning</h3>
<p>
	Version 1 keeps the original API's two calls and their output unchanged, and only adds to them: new optional
	parameters, new fields, new endpoints. Clients should ignore fields they don't know. A change that would break
	existing clients would go into a new version (<code>/api/v2/</code>) alongside this one, announced in the
	<a href="<?= $h("$repo/blob/main/CHANGELOG") ?>">changelog</a>.
</p>

<h3 id="support">Contact and support</h3>
<p>
	Questions, bugs and suggestions: <a href="<?= $h("$repo/issues") ?>">open an issue</a>, or e-mail
	<a href="mailto:webmaster@amsat.org">webmaster@amsat.org</a>.
</p>

<h2>Endpoints</h2>

<h3><span class="method">GET</span><code>/passes.php?objects</code></h3>
<p>The satellites, as an object mapping each name to its NORAD catalog number. Takes precedence over every other parameter.</p>
<p>Example: <?= $ex('passes.php?objects') ?></p>
<pre><code>{"AO-07": 7530, "UO-11": 14781, "ISS": 25544, "SO-50": 27607, "AO-91": 43017}</code></pre>

<h3><span class="method">GET</span><code>/passes.php?object=…</code></h3>
<p>The next passes over a location, earliest first. Passes whose maximum elevation is 0° are skipped.</p>
<p>Examples: <?= $ex('passes.php?object=ISS&location=FN42') ?>, <?= $ex('passes.php?object=SO-50&lat=42.36&lon=-71.06&alt=20&count=5') ?></p>
<table>
	<tr><th>Parameter</th><th>Required</th><th>Meaning</th></tr>
	<tr><td><code>object</code></td><td>yes</td><td>Satellite name from <code>?objects</code></td></tr>
	<tr><td><code>location</code></td><td rowspan="3"><code>location</code>, or <code>lat</code> and <code>lon</code></td><td>Maidenhead locator, 2, 4 or 6 characters (<code>FN</code>, <code>FN42</code>, <code>FN42ab</code>). The south-west corner of the square is used. Wins if both are given</td></tr>
	<tr><td><code>lat</code></td><td>Latitude, -90 to 90, north positive</td></tr>
	<tr><td><code>lon</code></td><td>Longitude, -180 to 180, east positive</td></tr>
	<tr><td><code>alt</code></td><td>no</td><td>Observer altitude in metres, -500 to 9000. Default 0</td></tr>
	<tr><td><code>count</code></td><td>no</td><td>Number of passes, 1 to 50. Default 10</td></tr>
</table>
<pre><code>[
  {
    "AOS_time": "2026-11-29T14:05:00Z",
    "pass_duration": "PT00H10M24S",
    "AOS_azimuth": 212,
    "max_elevation": 38,
    "max_elev_azimuth": 140,
    "LOS_azimuth": 61,
    "LOS_time": "2026-11-29T14:15:24Z"
  }
]</code></pre>
<table>
	<tr><th>Field</th><th>Meaning</th></tr>
	<tr><td><code>AOS_time</code></td><td>Acquisition of signal: the satellite rises above the horizon</td></tr>
	<tr><td><code>pass_duration</code></td><td>ISO 8601 duration from AOS to LOS</td></tr>
	<tr><td><code>AOS_azimuth</code></td><td>Azimuth at AOS</td></tr>
	<tr><td><code>max_elevation</code></td><td>Highest elevation during the pass</td></tr>
	<tr><td><code>max_elev_azimuth</code></td><td>Azimuth at the highest elevation</td></tr>
	<tr><td><code>LOS_azimuth</code></td><td>Azimuth at loss of signal</td></tr>
	<tr><td><code>LOS_time</code></td><td>Loss of signal: the satellite sets. Added in 2026</td></tr>
</table>

<h3><span class="method">GET</span><code>/track.php?object=…</code></h3>
<p>
	The ground track: the point on Earth directly below the satellite, once a minute from now until
	<code>minutes</code> from now (inclusive, so 181 points by default). <code>minutes</code> is 1 to 1800, default 180.
	Positions are whole degrees; <code>timestamp</code> is Unix seconds.
</p>
<p>Example: <?= $ex('track.php?object=ISS&minutes=90') ?></p>
<pre><code>{
  "object": "ISS",
  "norad": 25544,
  "points": [
    {"time": "2026-11-29T14:00:00Z", "timestamp": 1795960800, "lat": 41, "lon": -64}
  ]
}</code></pre>

<h3><span class="method">GET</span><code>/health.php</code></h3>
<p>
	Engine and data status: <code>ok</code>; <code>stale</code> (still HTTP 200) when the elements are older than
	72 hours; <code>down</code> (HTTP 503) when the engine, the elements or the satellite list is missing.
	<code>feed_sync</code> is the last refresh from the AMSAT GP feed, with any skipped satellites and why.
	<code>version</code> is the deployed commit.
</p>
<p>Example: <?= $ex('health.php') ?></p>

<h3><span class="method">GET</span><code>/openapi.php</code></h3>
<p>The OpenAPI 3.0 document, for client generators and the <a href="./docs.php">Swagger UI</a>.</p>

<h2 id="errors">Errors</h2>
<table>
	<tr><th>Status</th><th><code>passes.php</code> body</th><th>Other endpoints</th><th>When</th></tr>
	<tr><td>200</td><td>list of passes, or <code>[]</code> if none were predicted</td><td>result</td><td>Success</td></tr>
	<tr><td>400</td><td><code>[]</code></td><td><code>{"error": "…"}</code></td><td>Missing or invalid parameter: unknown <code>object</code>, bad locator, <code>lat</code>/<code>lon</code>/<code>alt</code> out of range, no location</td></tr>
	<tr><td>503</td><td><code>[]</code></td><td><code>{"error": "…"}</code></td><td>The satellite list or the engine is unavailable</td></tr>
</table>
<p class="note">
	<code>passes.php</code> errors keep the body <code>[]</code>, as the original API did, so clients that only look at
	the body behave as before. Check the status code to tell an error from &ldquo;no passes&rdquo;.
	Out-of-range <code>count</code> or <code>minutes</code> fall back to the default rather than failing.
</p>

<h2 id="compatibility">Compatibility with the original API</h2>
<p>
	The two original calls, <code>?objects</code> and <code>?object=…&amp;location=…</code>, return the same data as before.
	Since 2026 the API also has the <code>lat</code>, <code>lon</code>, <code>alt</code> and <code>count</code> parameters,
	the <code>LOS_time</code> field, <code>track.php</code>, <code>health.php</code> and these documents. Invalid requests now
	return HTTP 400 (body still <code>[]</code>); before they returned 200.
</p>

<h2 id="acknowledgments">Acknowledgments</h2>
<p>
	The tool was created by Emily Clarke, NI1Q, and its predictions come from PREDICT by John A. Magliacane, KD2BD.
	See the <a href="<?= $h("$repo/blob/main/ACKNOWLEDGMENTS.md") ?>">acknowledgments</a> for everyone who has contributed.
</p>
</main>
</body>
</html>
