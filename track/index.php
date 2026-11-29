<?php	

require($_SERVER['DOCUMENT_ROOT'] . "/paths.inc");

// Nov 2026 security fix: request data is no longer extract()ed into
// variables. Each field is read and validated explicitly.
require_once(__DIR__ . "/safe_input.php");

$lang = trk_lang(trk_param("lang", "en"));	// allow-list, no file paths
require(__DIR__ . "/$lang.php");
require("tracking.php");

$doPredict = (trk_param("doPredict") !== null);
$saveme    = (trk_param("saveme") === "1");
$satellite = trk_sat(trk_param("satellite"), $norads);	// null if not in objects.php
$count     = trk_int(trk_param("count"), 10, 50, 10);
$latdir    = trk_dir(trk_param("latdir"));
$longdir   = trk_dir(trk_param("longdir"));
$lat       = trk_float(trk_param("lat"), -90, 90);
$lng       = trk_float(trk_param("lng"), -180, 180);
$ele       = trk_float(trk_param("ele"), -500, 9000);
$loc       = trk_grid(trk_param("loc"));


// make sure we have current keps to work with

$tleFile="/var/amsat/tle/predict.tle";

$ftime=filectime($tleFile);
$time=time();

// Keps refresh from this page was turned off 11 DEC 2019 JBF (updateKeps).


if($saveme && $doPredict)
{
$arr_cookie_options = array ('expires' => time() + (3600 * 24 * 365), 
				'path' => '/',
				'domain' => '.amsat.org', 
				'secure' => true,
				'httponly' => false,
				'samesite' => 'Strict'  );

	setcookie("position", "$latdir, " . (string)$lat . ", $longdir, " . (string)$lng . ", " . (string)$ele, $arr_cookie_options);
}

if(!$saveme && $doPredict)	
		setcookie("position", "", time() - 3600,"/", ".amsat.org");

if(isset($_COOKIE['position']) && is_string($_COOKIE['position']) && !$doPredict)
{
	$position=array_pad(array_map('trim', explode(",", $_COOKIE['position'])), 5, "");
	$latdir=trk_dir($position[0]);
	$lat=trk_float($position[1], -90, 90);
	$longdir=trk_dir($position[2]);
	$lng=trk_float($position[3], -180, 180);
	$ele=trk_float($position[4], -500, 9000);
	$saveme=true;
}

if($doPredict)
{
	$predictions=($satellite === null) ? false : predictPasses($satellite, $latdir, $lat, $longdir, $lng, $ele, $count);

	require($root . "/lib/head.inc");
?>

<!-- do not edit anything above this line except the title line -->

<table border="0" cellspacing="2" cellpadding="10" align="center">
	<tr>
		<td>
			<?php 
			if($predictions !== false)
			{
			?>
			<table bgcolor="gray" cellspacing="1" cellpadding="3">
				<tr bgcolor="#f0f8ff">
					<td colspan="9" align="center" nowrap>
					<span class="h4span">	<?php echo($title . "  - " . trk_h($satellite)); ?></span><br>
					<?php 
					$satstr = rawurlencode($satellite);
					echo("<a href=\"satloc.php?lang=$lang&amp;satellite=$satstr\">$viewLocation " . trk_h($satellite) . "</a>"); 
					?>
					</td>
				</tr>
				<tr bgcolor="LightYellow">
					<?php
						foreach($tHead as $tmp)
							echo("<th nowrap class=\"small\">$tmp</th>");
					?>
				</tr>
				<?php 
					
					$color="gainsboro";
					foreach($predictions as $prediction)
					{	
						
						if($color=="gainsboro") $color="white";
						else $color="gainsboro";
						echo("<tr bgcolor=\"$color\">");
						
						foreach($prediction as $cell)
							echo("<td class=\"small\" nowrap align=\"center\">$cell</td>");
						echo("</tr>");
					}
				?>
				
			</table>
			
			<?php 
			} 
			else 
			{
				echo("<h3 align=\"center\">$sorry</h3><p align=\"center\">$sorryDetail</p>"); 

				$bugdata="Error:No Results  Latitude:$lat  Longitude:$lng  Elevation:$ele  Satellite:$satellite";

			 } ?>
			
		</td>
	</tr>
</table>

	<br><p align="center"><span class="h4span"><?php echo($resultsShown); ?></span><br><?php echo($morePasses); ?></p>

<?php  

} else { 

require($root . "/lib/head.inc");

?>

<p></p>

<h3 align="center"><?php echo($title); ?></h3>
<h2 align="center"><?php echo($notice); ?><h2>


<div align="center">
	<p><?php echo($instructions); ?></p>
</div>
<?php } ?>




<script type="text/javascript">
	function checkLatLon(oF)
	{	
		var inputBad=false;
		
		var lat=oF.lat.value;
		var lng=oF.lng.value;
		var loc=oF.loc.value;
		if(oF.ele.value=="")
			oF.ele.value=0;
		var ele=parseInt(oF.ele.value);
		
		if(lat=="")
			lat=0;
		if(lng=="")
			lng=0;
			
		if(isNaN(lat))
			lat=0;
		if(isNaN(lng))
			lng=0;

		if(loc != "" && parseFloat(lat)==0 || parseFloat(lng) == 0)
		{
			loc2deg(oF);
			alert("<?php echo($posInvalid); ?>");
		}	

		var lat=oF.lat.value;
		var lng=oF.lng.value;
		var loc=oF.loc.value;
		
		if(isNaN(parseFloat(lat)) || isNaN(parseFloat(lng)))
			inputBad=true;
		
		if(lng.indexOf(" ") != -1 || lng.indexOf(" ") != -1)
			inputBad=true;
		
		if(lng.indexOf(",") != -1 || lng.indexOf(",") != -1)
			inputBad=true;

			
		if(inputBad==true)
			alert("<?php echo($posBad); ?>");

		if(ele > 8840 || ele < -396 || isNaN(ele))
		{
			inputBad=true;
			alert("<?php echo($badEle); ?>");
		}
	
		return(!inputBad);
	
	}

</script>

<form action="<?php echo(trk_h($_SERVER['SCRIPT_NAME'])); ?>" method="post" onSubmit="return checkLatLon(this);" name="oForm">
	<table border="0" cellspacing="1" cellpadding="6" align="center" bgcolor="gray"><input type="hidden" name="lang" value="<?php echo(trk_h($lang)); ?>" border="0">
		<tr bgcolor="white">
			<td class="medium" colspan="2" align="center" nowrap><b><?php echo($show); ?>:&nbsp;<select name="satellite" size="1">
							<?php 
			foreach($sats as $sat)
			{
				$tag="";
				if($sat===$satellite)
					$tag=" selected ";
				echo("<option value=\"" . trk_h($sat) . "\"$tag>" . trk_h($sat) . "</option>\n");
			}
			?>
						</select> <?php echo($forNext); ?> <select name="count" size="1">
							<?php 
					$number=9;
					while(++$number < 51)
					echo("<option value=\"$number\">$number</option>\n");
					?>
						</select> <?php echo($passes); ?></b></td>
		</tr>
		<tr>
				<td class="medium" align="right" nowrap bgcolor="#f0ffff" width="50%"><b><?php echo($gridCalc); ?>:</b></td>
				<td class="medium" bgcolor="#f0ffff" width="50%"><b><input type="text" name="loc" size=8 value="<?php echo(trk_h($loc)); ?>"><input type="button" value="<?php echo($bCalcPos); ?>" onClick="loc2deg(this.form)"></b></td>
			</tr>
		<tr>
			<td class="medium" colspan="2" align="center" nowrap bgcolor="#ffffe0"><i><b><?php echo($or); ?></b></i></td>
		</tr>
		<tr>
			<td class="medium" align="right" nowrap bgcolor="#ffefd5" width="50%"><b><?php echo($decLat); ?>:<font color="#8b0000"></font></b></td>
			<td class="medium" nowrap bgcolor="#ffefd5" width="50%"><b><input type="text" name="lat" size="10" value="<?php echo(trk_h($lat)); ?>" border="0">&nbsp;<select name="latdir" size="1">
							<option value=" "><?php echo($north); ?></option>
							<option value="-" <?php if($latdir=="-") echo(" selected "); ?>><?php echo($south); ?></option>
						</select></b></td>
		</tr>
		<tr>
			<td class="medium" align="right" nowrap bgcolor="#ffefd5" width="50%"><b><?php echo($decLng); ?>:<font color="#8b0000"></font></b></td>
			<td class="medium" nowrap bgcolor="#ffefd5" width="50%"><b><input type="text" name="lng" size="10" value="<?php echo(trk_h($lng)); ?>" border="0">&nbsp;
<select name="longdir" size="1">
							<option value=" "><?php echo($west); ?></option>
							<option value="-" <?php if($longdir=="-") echo("selected"); ?>><?php echo("$east"); ?></option>
						</select></b></td>
		</tr>
		<tr>
			<td class="medium" align="right" nowrap bgcolor="#f5f5f5" width="50%"><b><?php echo($elev); ?>:</b></td>
			<td class="medium" nowrap bgcolor="#f5f5f5" width="50%"><b><input type="text" name="ele" size="6" value="<?php echo(trk_h($ele)); ?>" border="0"></b></td>
		</tr>
		<tr bgcolor="white">
			<td class="medium" colspan="2" align="center" nowrap><b><input type="submit" name="doPredict" value=" <?php echo($predict); ?> " border="0"><br>
						
				&nbsp;<br>
						<input type="checkbox" name="saveme" value="1" <?php if($saveme) echo(" checked "); ?>" border="0"><?php echo($savePos); ?></b>

</td>
		</tr>
	</table>
	<p><hr></p><h5 align="center"><?php echo($sw); ?></h5><hr><p align="center" class="small"><?php echo("$kd2bd<br>"); ?>
		 <?php $offset=date("Z", time()); $gmt=$ftime-$offset; echo(date("Y M j H:i:s \U\T\C", $gmt)); 
		
		if($lang != "en")
			echo("<br><br>$translator<br>");
		
		?> </p>
</form><!-- do not edit anything beyond this line --><?php 
require($root."/lib/foot.inc"); 

?>

