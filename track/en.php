<?php

/* -----------------------------------------

en.php = English language text module for the prediction module

to change the the language, invoke:
http://www.amsat.org/amsat-new/tools/predict/index.php?lang=tt

where tt = the two letter country code of the language module.

-----------------------------------------------

Instructions for translators

	1 -	Please translate the strings on the right side of the "=" symbol. 
		Do not translate any string on the left side of the "=" symbol.

	2 - 	Please use the appropriate html entities for accented characters. For example, to 
		display the ñ character please use the HTML entity "&ntilde;" or it's numeric 
		equivalent &#x001F;
		
	3 -	If a string contains any HTML tags (for example <br>) do not translate the tag.
	
	4 -	You do not need to translate these instructions.

	5 - 	Please make sure strings are enclosed in quotes and terminated with a semicolon

	6 -	Save your translation with the letter code you would prefer - for example, rename to 
		"es.php" for Spanish or "nl.php" for Nederlander.

	7 - 	When you finish your translation please email this to W0EEC.
		
---------------------------------------------------- */


$title = "AMSAT Online Satellite Pass Predictions";

$notice = "";

$bad_server = "Unauthorized Access";

$detection = "<p>We have detected that you are trying to use the AMSAT website in a way it was not designed to support.  </p>
We regret that due to abuses we can no longer honor requests from outside the AMSAT domain.  This includes our contact and bug forms and other areas where malicious intent may occur. You may also see this warning if you are using Anti-Virus, firewall and privacy programs such as Norton Internet Security that prevents us from determining where the request originated (URL Authentication).</p><p> If this is the case, please refer to your anti-virus pr privacy program for instructions to allow AMSAT.ORG to detect this information.  This may be as simple as adding AMSAT.ORG to your list of trusted sites.</p>";

$apology = "We apologize for any inconvenience you may experience and encourage you to use the site in the way it was intended.";

// results table header information

// do not translate the next line
$tHead=array();

$tHead[0] = "Date (UTC)";
$tHead[1] = "AOS (UTC)";
$tHead[2] = "Duration";
$tHead[3] = "AOS<br>Azimuth";
$tHead[4] = "Maximum<br>Elevation";
$tHead[5] = "Max El <br>Azimuth";
$tHead[6] = "LOS<br>Azimuth";
$tHead[7] = "LOS (UTC)";

// error strings

$sorry = "No Results Predicted";

$sorryDetail = "We are sorry - there were no results returned for your prediction.If you believe this was in error in our prediction engine please use the Bug report form at the bottom of this page to notify the Web Team.";

$instructions = "Please select a satellite and provide your latitude, longitude and elevation or calculate them from your <br>grid square. If you choose we will save your position information in a cookie on your <br>system for future predictions.";

$posInvalid = "No valid latitude and longitude detected - attempting to compute from gridsquare";

$posBad = "Your latitude or longitude is not entered correctly.  Lat and Lon must be decimal degrees and must not contain any spaces or punctuation other than than the decimal point (period).";

$badEle = "Error - Your elevation must not be greater than 8840 meters or less than -396 meters";

$show = "Show Predictions for";

$forNext = "for Next";

$passes = "Passes";

$gridCalc = "Calculate Latitude and Longitude<br>from Gridsquare";

$bCalcPos = "Calculate Position";

// position information

$decLat = "Enter Decimal Latitude";
$decLng = "Enter Decimal Longitude";
$elev = "Elevation in meters AMSL";

$or = "Or";

// directions

$north = "North";
$south = "South";
$east = "East";
$west = "West";

$predict = "Predict";

$savePos = "Save my location for later use";
$example = "*example XX.xxxxx";

$resultsShown = "This prediction should not be used for precise scientific analysis";

$viewLocation = "View the current location of";

$morePasses = "Use the form below to request more pass predictions";

$sw="For the best in full featured tracking software visit <a href=$AMSAT_Store>The AMSAT Store</a>";

$kd2bd = "Based on the Predict engine, courtesy of John Magliacane, KD2BD";
$w0eec = "Web application concept and development by Emily Clarke, W0EEC";
$celestrak = "Keplerian Elements provided courtesy of <a href=\"http://www.celestrak.com\">Dr. T.S. Kelso and Celestrak</a><br>Keplerian Elements updated at";

// in the next line change the language, name and callsign as translator

$translator = "English language translation by Emily Clarke, W0EEC"

?>
