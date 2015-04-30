<?php

	ini_set('memory_limit', '2G');

	if(!$argv[1] || !$argv[2]) {
		die('USAGE: parser.php DIRECTORY PATTERN');
	} elseif(!is_dir($argv[1])) {
		die($argv[1] . ' is not a valid directory');
	}

	$argv[2] = str_replace('*', '(.*)', str_replace('.', '\.', $argv[2]));

	$AccessArray = [];
	$OldAccessArray = [];

	if(file_exists("datafile.csv")) {
		$fh = fopen("datafile.csv", "r");

		error_log('Loading data into memory...');

		while(($Line = fgetcsv($fh))) {
			$OldAccessArray[$Line[0]] = $Line[1];
		}
		
		fclose($fh);

		error_log('Done!');
	}

	$Directory = new DirectoryIterator($argv[1]);

	error_log('Parsing log files...');

	foreach($Directory as $Name => $Object) {
		error_log('Checking "' . $Object->getFilename() . '" against "' . $argv[2] . '"');
		if($Object->isFile() && preg_match('#^' . $argv[2] . '$#', $Object->getFilename())) {
			if(preg_match('/.gz$/', $Object->getFilename())) {
				$fh = gzopen($Object->getPathname(), 'r');
			} else {
				$fh = fopen($Object->getPathname(), 'r');
			}
			error_log('  ' . $Object->getFilename() . '...');
			while(($Line = fgets($fh))) {
				$Temp = [];
				if(preg_match("/([0-9]{1,2})\/([a-zA-Z]{3})\/([0-9]{4})\:([0-9]{1,2})\:([0-9]{1,2})\:([0-9]{1,2})\ \+([0-9]{4})/", $Line, $Temp)) {
					$Date = new DateTime($Temp[0]);
					$AccessArray[$Date->format('D, M d, Y H:i:s O')]++;
				} 
			}
			fclose($fh);
		}
	}

	error_log('Done!');

	$fh = fopen("datafile.csv", "w");

	error_log('Merging in new data...');

	$AccessArray = array_merge($OldAccessArray, $AccessArray);
	ksort($AccessArray);

	error_log('Done!');

	error_log('Saving data...');

	foreach($AccessArray as $Key => $Value) {
		fputcsv($fh, [$Key, $Value]);
	}

	fclose($fh);

	error_log('Done!');

?>