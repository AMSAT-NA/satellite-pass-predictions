<?php
// Pass prediction form and results. Reads satellites and passes from the API.

require_once __DIR__ . '/lib/bootstrap.php';

$lang = spp_lang(spp_param('lang', 'en'));
$AMSAT_Store = STORE_URL;	// used inside the strings files
require __DIR__ . "/lang/$lang.php";

$norads = spp_api('passes.php', array('objects' => ''));
$sats = is_array($norads) ? spp_satellite_names($norads) : array();
$health = spp_api('health.php');

$doPredict = (spp_param('doPredict') !== null);
$saveme    = (spp_param('saveme') === '1');
$satellite = spp_param('satellite');
if (!in_array($satellite, $sats, true)) $satellite = null;
$count     = spp_int(spp_param('count'), 10, 50, 10);
$latdir    = spp_dir(spp_param('latdir'));
$longdir   = spp_dir(spp_param('longdir'));
$lat       = spp_float(spp_param('lat'), -90, 90);
$lng       = spp_float(spp_param('lng'), -180, 180);
$ele       = spp_float(spp_param('ele'), -500, 9000);
// An empty field means 0, as it always has; a non-empty invalid one means no prediction.
$posValid  = !(spp_param('lat', '') !== '' && $lat === null) && !(spp_param('lng', '') !== '' && $lng === null)
	&& !(spp_param('ele', '') !== '' && $ele === null);
$loc       = spp_grid(spp_param('loc'));

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
	|| (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$cookieOpts = array('path' => '/', 'domain' => COOKIE_DOMAIN, 'secure' => $https, 'httponly' => false, 'samesite' => 'Strict');

if ($saveme && $doPredict)
	setcookie('position', "$latdir, " . (string)$lat . ", $longdir, " . (string)$lng . ', ' . (string)$ele,
		$cookieOpts + array('expires' => time() + 3600 * 24 * 365));

if (!$saveme && $doPredict)
	setcookie('position', '', $cookieOpts + array('expires' => time() - 3600));

if (isset($_COOKIE['position']) && is_string($_COOKIE['position']) && !$doPredict) {
	$position = array_pad(array_map('trim', explode(',', $_COOKIE['position'])), 5, '');
	$latdir  = spp_dir($position[0]);
	$lat     = spp_float($position[1], -90, 90);
	$longdir = spp_dir($position[2]);
	$lng     = spp_float($position[3], -180, 180);
	$ele     = spp_float($position[4], -500, 9000);
	$saveme  = true;
}

// Passes as table rows: date, AOS, duration, AOS az, max el, max el az, LOS az, LOS
$predictions = false;
if ($doPredict && $satellite !== null && $posValid) {
	$latN = spp_signed($latdir, $lat === null ? '0' : (string)$lat, 90);
	$lonW = spp_signed($longdir, $lng === null ? '0' : (string)$lng, 180);
	$alt  = $ele === null ? 0 : $ele;
	if ($latN !== null && $lonW !== null) {
		$apiPasses = spp_api('passes.php', array('object' => $satellite, 'lat' => $latN, 'lon' => 0.0 - $lonW, 'alt' => $alt, 'count' => $count));
		if (is_array($apiPasses) && count($apiPasses) > 0) {
			$predictions = array();
			foreach ($apiPasses as $p) {
				$aos = strtotime($p['AOS_time']);
				$los = strtotime($p['LOS_time']);
				$dur = $los - $aos;
				$predictions[] = array(
					gmdate('d M y', $aos), gmdate('H:i:s', $aos),
					sprintf('%02d:%02d:%02d', floor($dur / 3600), floor(($dur % 3600) / 60), $dur % 60),
					$p['AOS_azimuth'], $p['max_elevation'], $p['max_elev_azimuth'], $p['LOS_azimuth'],
					gmdate('H:i:s', $los),
				);
			}
		}
	}
}

spp_head($title);

if ($doPredict) {
?>
<table class="passes">
	<tr><td colspan="8" class="caption">
		<span class="h4span"><?php echo $title . '  - ' . spp_h($satellite); ?></span><br>
<?php if ($predictions !== false) { ?>
		<a href="satloc.php?lang=<?php echo $lang; ?>&amp;satellite=<?php echo rawurlencode($satellite); ?>"><?php echo $viewLocation . ' ' . spp_h($satellite); ?></a>
	</td></tr>
	<tr class="head"><?php foreach ($tHead as $tmp) echo "<th>$tmp</th>"; ?></tr>
<?php
	foreach ($predictions as $prediction) {
		echo '<tr>';
		foreach ($prediction as $cell) echo '<td>' . spp_h($cell) . '</td>';
		echo "</tr>\n";
	}
} else { ?>
	</td></tr>
	<tr><td colspan="8"><h3><?php echo $sorry; ?></h3><p><?php echo $sorryDetail; ?></p></td></tr>
<?php } ?>
</table>
<p class="center"><span class="h4span"><?php echo $resultsShown; ?></span><br><?php echo $morePasses; ?></p>
<?php } else { ?>
<h3 class="center"><?php echo $title; ?></h3>
<?php if (!empty($notice)) echo '<h2 class="center">' . $notice . "</h2>\n"; ?>
<p class="center lead"><?php echo $instructions; ?></p>
<?php } ?>

<script src="<?= spp_asset('assets/predict.js') ?>"></script>
<script>
	var SPP_MSG = {
		posInvalid: <?php echo json_encode(html_entity_decode($posInvalid, ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?>,
		posBad: <?php echo json_encode(html_entity_decode($posBad, ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?>,
		badEle: <?php echo json_encode(html_entity_decode($badEle, ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?>
	};
</script>

<form action="<?php echo spp_h($_SERVER['SCRIPT_NAME']); ?>" method="post" onsubmit="return checkLatLon(this);" name="oForm">
	<input type="hidden" name="lang" value="<?php echo spp_h($lang); ?>">
	<table class="form classic">
		<tr><td colspan="2" class="center"><b><?php echo $show; ?>:&nbsp;<select name="satellite">
<?php
foreach ($sats as $sat) {
	$tag = ($sat === $satellite) ? ' selected' : '';
	echo '<option value="' . spp_h($sat) . "\"$tag>" . spp_h($sat) . "</option>\n";
}
?>
			</select> <?php echo $forNext; ?> <select name="count">
<?php
for ($number = 10; $number <= 50; ++$number)
	echo "<option value=\"$number\"" . ($number === $count ? ' selected' : '') . ">$number</option>\n";
?>
			</select> <?php echo $passes; ?></b></td></tr>
		<tr class="grid">
			<td class="label"><b><?php echo $gridCalc; ?>:</b></td>
			<td><input type="text" name="loc" size="8" value="<?php echo spp_h($loc); ?>"><input type="button" value="<?php echo spp_h(html_entity_decode($bCalcPos, ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?>" onclick="loc2deg(this.form)"></td>
		</tr>
		<tr><td colspan="2" class="center or"><i><b><?php echo $or; ?></b></i></td></tr>
		<tr class="pos">
			<td class="label"><b><?php echo $decLat; ?>:</b></td>
			<td><input type="text" name="lat" size="10" value="<?php echo spp_h($lat); ?>">&nbsp;<select name="latdir">
				<option value=" "><?php echo $north; ?></option>
				<option value="-"<?php if ($latdir === '-') echo ' selected'; ?>><?php echo $south; ?></option>
			</select></td>
		</tr>
		<tr class="pos">
			<td class="label"><b><?php echo $decLng; ?>:</b></td>
			<td><input type="text" name="lng" size="10" value="<?php echo spp_h($lng); ?>">&nbsp;<select name="longdir">
				<option value=" "><?php echo $west; ?></option>
				<option value="-"<?php if ($longdir === '-') echo ' selected'; ?>><?php echo $east; ?></option>
			</select></td>
		</tr>
		<tr class="ele">
			<td class="label"><b><?php echo $elev; ?>:</b></td>
			<td><input type="text" name="ele" size="6" value="<?php echo spp_h($ele); ?>"></td>
		</tr>
		<tr><td colspan="2" class="center"><b><input type="submit" name="doPredict" value=" <?php echo spp_h(html_entity_decode($predict, ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?> "><br>&nbsp;<br>
			<label><input type="checkbox" name="saveme" value="1"<?php if ($saveme) echo ' checked'; ?>><?php echo $savePos; ?></label></b></td></tr>
	</table>
</form>
<div class="classic"><hr><h5 class="center"><?php echo $sw; ?></h5><hr>
<p class="center small"><?php echo $kd2bd; ?><br>
<?php
if (!empty($health['tle']['updated']))
	echo spp_h(gmdate('Y M j H:i:s \U\T\C', strtotime($health['tle']['updated'])));	// when the elements were last synced
if ($lang !== 'en')
	echo "<br><br>$translator<br>";
?>
</p></div>
<?php spp_foot(); ?>
