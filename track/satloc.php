<?php
	require($_SERVER['DOCUMENT_ROOT'] . "/paths.inc");
	require("tracking.php");
	$title="Satellite Tracking";
	$bodyEvents="onResize=\"document.oF.submit();\"";
	if(chkBrowser() == "NS")
	{
		require($root . "/lib/head.inc");
	?>
		<h3>Unsupported Browser</h3>
		<p>We apologize but we cannot support your browser for this feature.  This page is highly dynamic and uses a combination of the Predict engine, PHP, DHTML and Javascript.  It is not supported by Netscape 4.x or Lynx browsers. At the present time it has been tested successfully with the following browsers, most of which are available free of charge:
	<ul>
		<li>Firefox 0.8 and above</li>
		<li>Internet Explorer 6, 7 and 8 </li>
		<li>Mozilla 1.7.8</li>
		<li>Netscape 7.0 and 8.0</li>
		<li>Safari 1.2.1, 5.1</li>
		<li>Opera 8 or 9</li>
	    <li>Chrome 12.0</li>
	    <li>Omni Web 5.11 on a Mac with Snow Leopard</li>
	</ul>
</p>
	
	<?php 
		require($root . "/lib/foot.inc");
	
	die();

	}

// Nov 2026 security fix: no extract() of request data.
$lang = trk_lang(trk_param("lang", "en"));
$satellite = trk_sat(trk_param("satellite"), $norads);
if($satellite === null)
	$satellite="ISS";	// was AO-51, which is no longer in objects.php

	$title="Satellite Tracking for " . trk_h($satellite);

if(isset($_COOKIE['position']) && is_string($_COOKIE['position']))
{
	$position=array_pad(array_map('trim', explode(",", $_COOKIE['position'])), 5, "");
	$qthLat=trk_signed($position[0], $position[1], 90);
	$qthLng=trk_signed($position[2], $position[3], 180);
	if($qthLat === null || $qthLng === null) $nocookie=true;
} else { $nocookie=true; }


$predictions=getPredictions($satellite);

if($predictions == false)
	die("Sorry - the prediction engine is currently offline");

?>
<script type="text/javascript">

	var posX=new Array();
	var posY=new Array();
	var utc=new Array();

<?php 

	if(!isset($nocookie))
	{
		$qY= 182 - ($qthLat * 2);
		echo("var qthY=$qY; ");
		
		$qX = 362  - ($qthLng * 2);
		echo("var qthX=$qX;\n");
		
	}

	foreach($predictions as $position)
	{
		echo("utc.push(" . (float)$position["utc"] . ");");
		echo("posX.push(" . (float)$position["satX"] . ");");
		echo("posY.push(" . (float)$position["satY"] . ");");
	}
	

?>

</script>
<?php
	require($root . "/lib/head.inc");

?>
<script type="text/javascript">

<?php echo("var serverTime=" . (time() * 1000) . ";\n"); ?>
	
	var clk=new Date();
	local=clk.getTime();
 
//	3-Mar-2010: KB5MU - "There's a weakness in how that web page computes the time. 
//   It figures out the offset between your computer's clock and UTC, but then it 
//   stores that value forever in a browser cookie. If your computer's clock was off 
//   the first time you visited that web page, or if it's off now by a different 
//   amount, that error will be included in the displayed time, and in the position 
//   displayed as well." Thus the folllowing change...
	var servOffset=local-serverTime;
//	var servOffset=getCookie("servOffset");
//	
//	if(servOffset=="")
//	{
//		document.cookie="servOffset=" + (local - serverTime);
//		servOffset=local-serverTime;
//	}

</script>

<!-- do not edit anything above this line except the title line -->

<br>

	<p align="center"><span class="h3span">Current Position of <?php echo(trk_h($satellite)); ?></span><br><span id="curTime">&nbsp;</span><br>Current Location: <span id="pos">&nbsp;</span></p>
<form action="<?php echo(trk_h($_SERVER['SCRIPT_NAME'])); ?>" method="post" name="oF" enctype="application/x-www-form-urlencoded"><input type="hidden" name="lang" value="<?php echo(trk_h($lang)); ?>" border="0">
		<table width="100%">
			<tr>
				<td align="center">
					<div id="map" style="z-index:1; width:720; height:360; position:relative" align="center">
						<img id="iMap" src="trackMap.jpg" alt="" height="360" width="720" border="2">
					</div>
					<?php
						
						$cnt=0;
						$max=count($predictions) + 1;
						while($cnt < $max)
						{
							echo("<div id=\"dot$cnt\" style=\"z-index:2; position:absolute;visibility: hidden\">\n");
							echo("\n\t<span id=\"theDot$cnt\" style=\"color:yellow; font-size: 18px\">&#x2022;</span>\n</div>\n");
							$cnt+=10;
						}
						
					?>
					<div id="qth" style="z-index:3; position:absolute;visibility: hidden">
						<nobr><span style="color: orange">&#x25D8;</span><span class="smaller" style="background-color:Seashell">QTH</span></nobr>
					</div>
					<div id="sat" style="z-index:4; position:absolute; visibility:hidden">
						<span class="smaller" style="background-color:yellow"><?php echo(trk_h($satellite)); ?></span>
					</div>
				</td>
			</tr>
			<tr>
				<td align="center" width="50%">&nbsp;</td>
				
			</tr>
			<tr>
				<td align="center" width="50%"><b>Select a Different Satellite:</b>
				<select name="satellite" size="1" onchange="var satellite=this[this.selectedIndex].value; document.location.href='<?php echo(trk_h($_SERVER['SCRIPT_NAME']) . "?lang=$lang&amp;satellite=");?>' + encodeURIComponent(satellite);">
						<?php
						foreach($sats as $sat)
						{
							$tag="";
							if($sat===$satellite)
								$tag=" selected ";
							echo("<option value=\"" . trk_h($sat) . "\"$tag>" . trk_h($sat) . "</option>\n");
						}
						?>
 
					</select></td>
			</tr>
			<tr><td>
		<p class="small" align="center"><i>Note: Position is approximate and depends on your computer's performance.</i></p>
<?php 
	echo("<script type=\"text/javascript\">\n\t");
	
	if(!isset($nocookie))
		echo("window.setTimeout(\"paintQTH()\",100); \n\t");
	echo("window.setTimeout(\"displayTime()\", 150); \n\t");
	echo("window.setTimeout(\"moveSat()\",110); \n\t");
	echo("window.setTimeout(\"paintTrack()\", 120);\n");
	echo("</script>\n\n");

?>
	
	</td></tr><tr><td><hr></td></tr><tr><td align="center"><h5>For the best in full featured tracking software visit <a href=<?php echo $AMSAT_Store . "/index.php?cPath=2" ?>>The AMSAT Store</a></td></tr><tr><td><hr></td></tr><tr><td>
				<h3>Symbols and Track Information</h3>
				<p>There are primarily two symbols used on the track map - the satellite, which is identified by it's name, and your QTH. Your QTH will only appear if you have previously saved it on the <a href="index.php">Pass Prediction</a> page. If you don't see your QTH symbol, submit a pass prediction with the appropriate information and return to this page.</p>
	<p>The trackmap will also show a series of yellow dots that are the satellite's track. The track will be approximately 2 orbits or approximately 3 hours.</p>
				<h3>Credits</h3>
				<ul>
					<li>The tracking web application was conceived, designed and developed by Emily Clarke, W0EEC</li>
					<li>The Predict engine was developed by John Magliacane, KD2BD and is used with his permission.  Additional modifications to provide better accuracy were provided by Paul Williamson, KB4MU
				</ul>
				<h3>About Time</h3>
				<p>Time has been synchronized to UTC time at the AMSAT server so even if your PC's clock is off the time should be within 2 seconds of true UTC time.  If you are on a slow dial-up connection this time difference may be greater.  </p>
				<h3>Please provide feedback!</h3>
				<p>I'd love to hear from you. If you are using one of the supported browsers and are having trouble, please file a bug report using the link on the bottom of this page. If you are using a browser that is not listed and it is successful please let me know and I'll add it to the list and give you credit.</p>
				<h3>How it Works</h3>
				<p>The way this page works is that it downloads the selected satellite's predicted position from the Predict engine for the next 3 hours. The position of the satellite will update when the satellite moves 1/2 degree in either latitude or longitude.</p>
				<p>The tracking system &quot;refreshes&quot; the information each time you select a satellite. After 3 hours it will need to refresh the information from the Predict engine and retreive the next group of predictions. When this refresh operation occurs you will need to be connected to the internet or your browser will produce an error. You will know when the refresh occurs because the web page banner will change, and the satellite track will be updated.</p>
				<h3>Offline Operation</h3>
				<p>You can disconnect your computer from your internet service provider for the period when the computer is using the predictions downloaded from the server (while the satellite is following it's track) however after that time you will need to reconnect or the page will cease to function and display an error.  An error will also occur if you are trying to change satellites during offline operation.</p>
				<h3></h3>
			</td></tr></table
></form>
<!-- do not edit anything beyond this line -->
<?php
require($root."/lib/foot.inc"); 
?>
