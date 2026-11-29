<?php

	$keps=file_get_contents("http://www.celestrak.com/NORAD/elements/amateur.txt", 'r');
	$keps.=file_get_contents("http://www.celestrak.com/NORAD/elements/stations.txt", 'r');
	$keps.=file_get_contents("http://www.celestrak.com/NORAD/elements/tle-new.txt", 'r');
	$keps.=file_get_contents("http://www.celestrak.com/NORAD/elements/cubesat.txt", 'r');

	$sats=array("AO-51", "VO-52", "ARISSAT-1", "ISS", "AO-07", "RS-15","AO-16","LO-19", "FO-20", "AO-27", "IO-26",
 		"FO-29", "GO-32", "NO-44", "DELFI-C3", "SO-50", "CO-57", "CO-58", "COMPASS-1", "AAUSAT-II",
		"CUTE-1.7+APD II", "SEEDS II");
		
		$newKeps="";
		foreach($sats as $sat)
		{
		
			if(strpos($keps, $sat))
			{
				
				$head=strpos($keps, $sat) + strlen($sat);
				$head=strpos($keps, "\n", $head + 1) + 1;
				$tail=strpos($keps, "\n", $head);
				$tail=strpos($keps, "\n", $tail + 1);
				
				$newKeps.=$sat . "\n" . substr($keps, $head, $tail-$head) . "\n";
			}
			
		}
	echo("<pre>$newKeps</pre>");
		

	
	
	echo("Done updating Keps");

?>
