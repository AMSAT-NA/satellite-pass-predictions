<?php
// Current position and ground track of one satellite. Reads the track from
// the API; the map is drawn by assets/track.js.

require_once __DIR__ . '/lib/bootstrap.php';

$lang = spp_lang(spp_param('lang', 'en'));
$norads = spp_api('passes.php', array('objects' => ''));
$sats = is_array($norads) ? spp_satellite_names($norads) : array();

$satellite = spp_param('satellite');
if (!in_array($satellite, $sats, true))
	$satellite = 'ISS';

// Saved observer location (set on the prediction page): North / West positive.
$qth = null;
if (isset($_COOKIE['position']) && is_string($_COOKIE['position'])) {
	$position = array_pad(array_map('trim', explode(',', $_COOKIE['position'])), 5, '');
	$qLat = spp_signed($position[0], $position[1], 90);
	$qLonW = spp_signed($position[2], $position[3], 180);
	if ($qLat !== null && $qLonW !== null)
		$qth = array('x' => 362 - $qLonW * 2, 'y' => 182 - $qLat * 2);
}

// Map pixels: 720 x 360 image, 2 px per degree, east to the right.
// One point per minute; assets/track.js moves the satellite between them.
$points = array();
$track = spp_api('track.php', array('object' => $satellite, 'minutes' => 180));
if (is_array($track) && !empty($track['points'])) {
	$lastX = $lastY = null;
	foreach ($track['points'] as $p) {
		$x = 361 + round($p['lon'] * 2);
		$y = 181 - round($p['lat'] * 2);
		if ($x !== $lastX || $y !== $lastY) {
			$points[] = array('t' => (int)$p['timestamp'], 'x' => $x, 'y' => $y);
			$lastX = $x; $lastY = $y;
		}
	}
}

$title = 'Satellite Tracking for ' . spp_h($satellite);
spp_head($title);

if (!$points) {
	echo '<h3 class="center">Sorry - the prediction engine is currently offline</h3>';
	spp_foot();
	exit;
}
?>
<p class="center"><span class="h3span">Current Position of <?php echo spp_h($satellite); ?></span><br><span id="curTime">&nbsp;</span><br>Current Location: <span id="pos">&nbsp;</span></p>

<div id="map" class="map">
	<img id="iMap" src="<?= spp_asset('assets/trackMap.jpg') ?>" alt="World map" width="720" height="360">
</div>

<form action="<?php echo spp_h($_SERVER['SCRIPT_NAME']); ?>" method="get" name="oF" class="center">
	<input type="hidden" name="lang" value="<?php echo spp_h($lang); ?>">
	<b>Select a Different Satellite:</b>
	<select name="satellite" onchange="this.form.submit();">
<?php
foreach ($sats as $sat) {
	$tag = ($sat === $satellite) ? ' selected' : '';
	echo '<option value="' . spp_h($sat) . "\"$tag>" . spp_h($sat) . "</option>\n";
}
?>
	</select>
	<noscript><input type="submit" value="Show"></noscript>
</form>
<p class="small center"><i>Note: Position is approximate and depends on your computer's performance.</i></p>

<script>
	var SPP_TRACK = <?php echo json_encode(array(
		'satellite'  => $satellite,
		'serverTime' => time() * 1000,
		'points'     => $points,
		'qth'        => $qth,
	), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script src="<?= spp_asset('assets/track.js') ?>"></script>

<hr><h5 class="center">For the best in full featured tracking software visit <a href="<?php echo spp_h(STORE_URL); ?>">The AMSAT Store</a></h5><hr>
<div class="help">
<h3>Symbols and Track Information</h3>
<p>There are primarily two symbols used on the track map - the satellite, which is identified by it's name, and your QTH. Your QTH will only appear if you have previously saved it on the <a href="index.php">Pass Prediction</a> page. If you don't see your QTH symbol, submit a pass prediction with the appropriate information and return to this page.</p>
<p>The trackmap will also show a series of yellow dots that are the satellite's track. The track will be approximately 2 orbits or approximately 3 hours.</p>
<h3>Credits</h3>
<ul>
<li>The tracking web application was conceived, designed and developed by Emily Clarke, NI1Q (formerly W0EEC)</li>
<li>The Predict engine was developed by John Magliacane, KD2BD and is used with his permission.  Additional modifications to provide better accuracy were provided by Paul Williamson, KB5MU
</ul>
<h3>About Time</h3>
<p>Time has been synchronized to UTC time at the AMSAT server so even if your PC's clock is off the time should be within 2 seconds of true UTC time.  If you are on a slow dial-up connection this time difference may be greater.  </p>
<h3>Please provide feedback!</h3>
<p>I'd love to hear from you. If you are using one of the supported browsers and are having trouble, please e-mail webmaster@amsat.org. If you are using a browser that is not listed and it is successful please let me know and I'll add it to the list and give you credit.</p>
<h3>How it Works</h3>
<p>The way this page works is that it downloads the selected satellite's predicted position from the Predict engine for the next 3 hours. The position of the satellite will update when the satellite moves 1/2 degree in either latitude or longitude.</p>
<p>The tracking system &quot;refreshes&quot; the information each time you select a satellite. After 3 hours it will need to refresh the information from the Predict engine and retreive the next group of predictions. When this refresh operation occurs you will need to be connected to the internet or your browser will produce an error. You will know when the refresh occurs because the web page banner will change, and the satellite track will be updated.</p>
<h3>Offline Operation</h3>
<p>You can disconnect your computer from your internet service provider for the period when the computer is using the predictions downloaded from the server (while the satellite is following it's track) however after that time you will need to reconnect or the page will cease to function and display an error.  An error will also occur if you are trying to change satellites during offline operation.</p>
</div>
<?php spp_foot(); ?>
