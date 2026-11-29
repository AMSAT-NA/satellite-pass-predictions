<?php

//JBF 14 January 2020   UMass Amherst Integrated Learning Center
//JBF 28 July 2023 update TLE file location
header('Content-Type: application/json');
require("tracking.php");
require("maidenhead.php");

$norads=getObjects();
$sats=array_keys($norads);
$tleFile="/var/www/www.amsat.org/tle/dailytle.txt";

// Nov 2026 security fix: no extract() of request data.
$location = trk_grid(trk_param("location"));	// Maidenhead locator or null
$object = trk_sat(trk_param("object"), $norads);	// must be in objects.php

if(isset($_GET["objects"]) || isset($_POST["objects"])){
    echo json_encode($norads);
    exit();    
}
else if ($location !== null && $object !== null){
    $ele = 0;
    $count = 10;
    $latlong = get_grid_square($location);
    [$lat, $latdir, $long, $longdir] = $latlong;
}

else {
    echo("[]");
    exit();
}

//This array allows us to convert from text to numerical
//representation of the month
$months = array(
    "Jan" => "01",
    "Feb" => "02",
    "Mar" => "03",
    "Apr" => "04",
    "May" => "05",
    "Jun" => "06",
    "Jul" => "07",
    "Aug" => "08",
    "Sep" => "09",
    "Oct" => "10",
    "Nov" => "11",
    "Dec" => "12",
    );

//echo($latdir. " ". $lat. " " . $longdir. " ". $long);
$predictions = predictPasses($object, $latdir, $lat, $longdir, $long, $ele, $count);

$predicts = array();
foreach(($predictions ?: array()) as $prediction){
    //convert AOS date and time to ISO 8601 format
    $date = explode(" ", $prediction[0]);
    $AOS_time = "20". $date[2]."-". $months[$date[1]] . "-" . $date[0];
    $AOS_time .= "T" . $prediction[1] . "Z";

    //now convert the pass duration to ISO 8601
    $duration = explode(":", $prediction[2]);
    $pass_duration = "PT". $duration[0]. "H". $duration[1]. "M". $duration[2]. "S";

    $predict["AOS_time"]         = $AOS_time;
    $predict["pass_duration"]    = $pass_duration;
    $predict["AOS_azimuth"]      = $prediction[3];
    $predict["max_elevation"]    = $prediction[4];
    $predict["max_elev_azimuth"] = $prediction[5];
    $predict["LOS_azimuth"]      = $prediction[6];
    $predicts[]=$predict;
	
}
echo json_encode($predicts);
exit();

?>
