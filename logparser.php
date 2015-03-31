<?php
	$accessArray = [];
	$oldAccessArray = [];
	$theFile = fopen("access.log", "r");
	$dataFile = fopen("datafile.csv", "r");

	while(($thisLine = fgetcsv($dataFile))) {
		$oldAccessArray[$thisLine[0]] = $thisLine[1];
	}
	
	fclose($dataFile);
	$dataFile = fopen("datafile.csv", "w");


	while(($thisLine = fgets($theFile))) {
		$temp = [];
		if(preg_match("/[0-9]{1,2}\/[a-zA-Z]{3}\/[0-9]{4}\:[0-9]{1,2}\:[0-9]{1,2}\:[0-9]{1,2}\ \+[0-9]{4}/", $thisLine, $temp)) {
			$accessArray[$temp[0]]++;
		} 
	}
	
	$accessArray = array_merge($oldAccessArray, $accessArray);
	
	foreach ($accessArray as $key => $value) {
		fputcsv($dataFile, [$key, $value]);
	}
?>