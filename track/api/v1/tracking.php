<?php

date_default_timezone_set('UTC');
require("objects.php");
$norads=getObjects();
$sats=array_keys($norads);
$tleFile="/srv/ftp/amsat/keps/current/nasabare.txt";

//-From K6VUG------ 02 APR 2015------------------//
foreach($sats as $sat) {
 if (strpos($sat,"-")== 2) 
  $a1[] = $sat;
 elseif  ($sat == "ISS") 
   $iss[] = $sat; 
 else
  $a2[] = $sat;
}
sort($a1); sort($a2);

//ISS is most popular, so we will list it first
$sats=array_merge($iss, $a1,$a2);
//-----------------------------------------------//

function getTrack($satellite)
{
	$predict="/var/amsat/tle";
	$start=time();
	$increment="180m";	// track dots for 180 minutes
	$dots_every=2;		// dots every 2 minutes
		
	if($satellite == "AO-10")
	{
		$increment="1800m";
		$dots_every=20;
	}
	
	$objects=getObjects();	// get the global satellite list
	$satelliteid=$objects[$satellite] . "U";
	$cmd="timeout -s 9 2s /var/amsat/bin/predict-ptw7 -t $predict/predict.tle  -q \\!AMSAT,37,122,200, -f $satelliteid $start +$increment";

	
	$results="";		

	$ph=popen($cmd, 'r');
	
	if($ph == false) 
	{ 
		$errorStr=("Process Open Fail");
		$count=0; 
		
	} else {
	
		stream_set_blocking($ph, false);	// no blocking calls
		stream_set_timeout($ph, 2);		// tell the stream to wait 2 seconds for predict respond

		extract(stream_get_meta_data($ph));	// extract the stream metadata array			
		
		while($eof === false && $timed_out===false)
		{	
			$results.=fread($ph, 2048);
			
			extract(stream_get_meta_data($ph));	// extract the stream metadata array
		}
		pclose($ph);
	}
	
	$aResults=explode("\n", $results);

	$track=array();

	for($i=0; $i < ($increment + 1); $i += $dots_every)
	{		
		$results=$aResults[$i];
		$results=str_replace("  ", " ",$results);
		$results=str_replace("  ", " ",$results);
		$results=str_replace(" ", ",", $results);		
		$tmp=explode(",",$results);
		
		$trkLat=$tmp[7];
		$trkLng=$tmp[8];	
		if($trkLng > 180)
			$trkLng=-(360-$trkLng);
			
		$trkY= 182 - ($trkLat * 2);
		$trkX= 362 - ($trkLng * 2);
		
		array_push($track, array("X" => $trkX, "Y" => $trkY));
	}
	return($track);
}

function getPredictions($satellite)
{
	$predict="/var/amsat/tle";
	$tle=file($predict . "/predict.tle");

	// debug ... echo("getPredictions: Satellite $satellite <br>");

	$start=time(); // start the track now
	$secs=10800;	// 
	
	if($satellite == "AO-10")
		$secs="1800m";
			
	$objects=getObjects();	// get the global satellite list
	if (array_key_exists($satellite, $objects))
	{
		$satelliteid=$objects[$satellite] . "U";
		$cmd="/var/amsat/bin/predict-ptw7 -t $predict/predict.tle  -q \\!AMSAT,37,122,200, -f $satelliteid $start +$secs";
	}
	else 
	{
		// debug ... echo("FAILED: Satellite $satellite <br>");
		return(false);
	}
	
	
	$results="";		

	$ph=popen($cmd, 'r');
	
	if($ph == false) 
	{ 
		$errorStr=("Process Open Fail");
		$count=0; 
		
	} else {
	
		stream_set_blocking($ph, false);	// no blocking calls
		stream_set_timeout($ph, 2);		// tell the stream to wait 2 seconds for predict respond

		extract(stream_get_meta_data($ph));	// extract the stream metadata array			
		
		while($eof === false && $timed_out===false)
		{	
			$results.=fread($ph, 2048);
			
			extract(stream_get_meta_data($ph));	// extract the stream metadata array
		}
		pclose($ph);
	}
	
	$aResults=explode("\n", $results);

	$track=array();
	$lastX=-1;
	$lastY=-1;

	if($aResults[0] == "") // no results returned
	{	
		return(false);
		
	} else {
		
		for($i=0; $i < (count($aResults) - 1); ++$i)		// check every response
		{		
			$results=$aResults[$i];
			$results=str_replace("  ", " ",$results);
			$results=str_replace("  ", " ",$results);
			$results=str_replace(" ", ",", $results);		
			$tmp=explode(",",$results);
			
			if(!isset($tmp[7]))
			{ echo("Index: $i <br>");
				debug($tmp);
			}
			
			$trkLat=$tmp[7];
			$trkLng=$tmp[8];	
			if($trkLng > 180)
				$trkLng=-(360-$trkLng);
	
			$utc= $tmp[0];
			$trkY= 181 - round ($trkLat * 2);
			$trkX= 361 - round($trkLng * 2);
			
			if($lastX != $trkX || $lastY!=$trkY)	// only take unique values of lat & lng
			{
				$lastX=$trkX;
				$lastY=$trkY;
				array_push($track, array("utc" => $utc,"satX" => $trkX, "satY" => $trkY));
			}
		}
			
		return($track);
	}
}

function predictPasses($satellite, $latdir, $lat, $longdir, $lng, $ele, $count)
{

	$predict="/var/amsat/tle/";
	$objects=getObjects();	// get the global satellite list

	// debug ... echo("predictPasses: Satellite $satellite <br>");

	if (!array_key_exists($satellite, $objects)) {
		// debug ... echo("predictPasses array_key_exists FAILED: Satellite $satellite <br>");
		return(false);	
	}

	$predictions=array();
	$start=time();
	$failsafe=$count;	// make sure we dont get as many faux passes as the results we are looking for
	while($count--)
	{
		// debug ... echo("predictPasses count-- = $count, Satellite $satellite <br>");

		if($lat== "" || $lat > 90) $lat=0;
		if($lng=="" || $lng > 180) $lng=0;
		if($ele=="") $ele=0;
		
		$satelliteid=$objects[$satellite] . "U";
		
		// debug ... echo("predictPasses start predict-ptw3 with \$satelliteid = $satelliteid, Satellite $satellite <br>");

// Add timeout.  Sometimes predict gets stuck consuming 100% cpu.  
// We don't know why JBF 18 AUG 2016

		$cmd="timeout -s 9 2s /var/amsat/bin/predict-ptw7 -t $predict/predict.tle  -q \\!AMSAT," . trim($latdir) . trim($lat). "," . trim($longdir) . trim($lng) . "," . trim($ele) . " -p $satelliteid $start";


		$results="";


		$ph=popen($cmd, 'r');

		if($ph == false) 
		{ 
			 echo("predictPasses popen FAILED: Satellite $satellite <br>");
			return(false);	
					
		} else {
		
			stream_set_blocking($ph, false);	// no blocking calls
			stream_set_timeout($ph, 2);		// tell the stream to wait 2 seconds for predict respond

			$status=stream_get_meta_data($ph);	// extract the stream metadata array		
			extract($status);
			
			while($eof === false && $timed_out===false)
			{	
				$results.=fread($ph, 2048);
				
				$status=stream_get_meta_data($ph);	// extract the stream metadata array		
				extract($status);
			}
			pclose($ph);

			$results=str_replace("HOME is null or short<br>", "", $results);
			$ptr=strpos($results, " ");

			$tag=substr($results, 0,$ptr);
			$startTime=time() - (3600 * 48);	// compare a valid time against the time 2 days ago.		
	
			if(strlen($results) !== 0 && $startTime < $tag)
			{
				$results=str_replace("  ", " ",$results);
				$results=str_replace("  ", " ",$results);
				$results=str_replace(" ", ",", $results);
				
				$aRes=explode("\n",$results);
					
				unset($aRes[count($aRes) -1]);
				
				$total=count($aRes) -1;
				
				$temp=array();
				
				foreach($aRes as $a)
					array_push($temp, explode(",", $a));
				
				$max=count($temp);
				$ptr=1;
				$maxel=0;
				
				while($ptr < $max-1)
				{
					if(($temp[$ptr][4] > $temp[$ptr-1][4]) && $temp[$ptr][4] > 0)
						$maxel=$ptr;
					++$ptr;
				}
			
				$aAOS=$temp[0];
				$aTCA=$temp[$maxel];
				$aLOS=$temp[$total];
				
				$temp=array();
				
				$pEnd=$aLOS[0];
				
				if( $aTCA[4] > 0)	// check to make sure the maximum elevation is greater than zero degrees
				{				// if it is, then format the information and stuff it in the predictions array	
					$astart=strtotime($aAOS[2] . " " . $aAOS[3] . " GMT");
					$aend=strtotime($aLOS[2] . " " . $aLOS[3] . " GMT");
					$dur=$aend-$astart;
					
					$durS=$dur % 60;
					$durH=floor($dur / 3600);
					$durM=floor(($dur - ($durH* 3600)) / 60);
					$aDur=sprintf("%02d:%02d:%02d", $durH,$durM,$durS);
					
			
					array_push($temp, gmdate("d M y", $astart));
					array_push($temp, gmdate("H:i:s", $astart));
					array_push($temp, $aDur);
					array_push($temp, round($aAOS[5]));
					array_push($temp, round($aTCA[4]));
					array_push($temp, round($aTCA[5]));
					array_push($temp, round($aLOS[5]));
					array_push($temp, gmdate("H:i:s", $aend));
					
					array_push($predictions, $temp);
				} else {   
				
				if(isset($trace))
					echo_array(array("cmd" => $cmd,"temp" => $temp, "aRes" => $aRes, "aTCA" => $aTCA, "predictions" => $predictions, "trace" => $trace, "failsafe" => $failsafe, "pEnd" => $pEnd));  
				
				++$count;	// if maxel is == 0, don't penalize the user with the number of predictions
				--$failsafe;	// decrement the failsafe counter
				  
				  if($failsafe==0) {  	// make sure we take into consideration 
				  	$count=0;	// that Predict may not have any more data
					// debug ... echo("predictPasses failsafe = 0, Satellite $satellite <br>");
				  }
			 	}
			 	$start=$pEnd + 600;  // start looking for the next pass 10 minutes after this one
			} 
			else 
			{ 
				$count=0; 
			}
		} 
	}
	
	if(count($predictions) > 0)
	{
		return($predictions);
	}
	else
	{
		// debug ... echo("predictPasses count FAILED: Satellite $satellite <br>");
		return(false);
	}
}


function updateKeps($sats)
{

	global	$norads;
	
	$keps=" \n";
	$keps.=file_get_contents("ftp://ftp.amsat.org/amsat/keps/current/nasabare.txt", 'r');
	$keps .= "\n";

	if($keps != false)
	{
		// Do the Sats
		//
		$newKeps="";
		foreach($sats as $sat)
		{
			$norad=$norads[$sat];
			if((strpos($keps, $norad . "U")) !== false)
			{
			
				$head=strpos($keps, "1 $norad");
				if($head === FALSE) {
					$head=strpos($keps, "1 0$norad");
				}
				$tail=strpos($keps, "\n", $head);
				$line1=substr($keps, $head, $tail-$head);
				$head=strpos($keps, "2 $norad");
				if($head === FALSE) {
					$head=strpos($keps, "2 0$norad");
				}
				$tail=strpos($keps, "\n", $head);
				$line2=substr($keps, $head, $tail-$head);
				
				$newKeps.="$sat\n$line1\n$line2\n";
				
			} else { echo("Can't find $sat, $norad<br>"); }
			
		}
		$newKeps=trim($newKeps);
		$newKeps = str_replace("\r", "", $newKeps);
		$newKeps.="\n";
		
                //Suppress echo ... only need for debug JBF 18 MAR 2015
		//echo("<pre>$newKeps</pre>");
		$fh=fopen("/var/amsat/tle/predict.tle", "w");
		fwrite($fh, $newKeps, strlen($newKeps));
		fclose($fh);
	}
}
