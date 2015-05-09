<?php

	ini_set('memory_limit', '2G');

	// Read commandline arguments, first is the directory to search, second is the pattern to apply when looking for suitable files to parse.
	if(!$argv[1] || !$argv[2]) {
		die('USAGE: parser.php DIRECTORY PATTERN');
	} elseif(!is_dir($argv[1])) {
		die($argv[1] . ' is not a valid directory');
	}

	// Perform some string replacements to make the pattern into regexp understood by PHP
	$argv[2] = str_replace('*', '(.*)', str_replace('.', '\.', $argv[2]));

	$AccessArray = [];

	$Directory = new DirectoryIterator($argv[1]);

	error_log('Parsing log files...');

	// Loop each object in the directory
	foreach($Directory as $Name => $Object) {

		error_log('Checking "' . $Object->getFilename() . '" against "' . $argv[2] . '"');

		// Check if the current object is a file, and of it matches our pattern
		if($Object->isFile() && preg_match('#^' . $argv[2] . '$#', $Object->getFilename())) {

			// Different open-commands depending on if the file is gzipped or not
			if(preg_match('/.gz$/', $Object->getFilename())) {
				$fh = gzopen($Object->getPathname(), 'r');
			} else {
				$fh = fopen($Object->getPathname(), 'r');
			}

			error_log('  ' . $Object->getFilename() . '...');

			// Loop each line in the file
			while(($Line = fgets($fh))) {
				$Temp = [];

				// Find the date from the line
				if(preg_match("/([0-9]{1,2})\/([a-zA-Z]{3})\/([0-9]{4})\:([0-9]{1,2})\:([0-9]{1,2})\:([0-9]{1,2})\ \+([0-9]{4})/", $Line, $Temp)) {

					// Construct a DateTime-object with minute-precision
					$Date = new DateTime($Temp[1] . ' ' . $Temp[2] . ' ' . $Temp[3] . ' ' . $Temp[4] . ':' . $Temp[5] . ':00');

					// Initialize this minutes values, only done once per minute
					if(!isset($AccessArray[$Date->getTimestamp()])) {

						$AccessArray[$Date->getTimestamp()] = array(
							'date_time' => $Date->format('D, j M Y H:i:s O'), 
							'weekday' => $Date->format('N'), 
							'day_of_month' => $Date->format('d'), 
							'period' => ($Date->format('H') < 22 && $Date->format('H') > 18 ? 4 : ($Date->format('H') > 12 ? 3 : ($Date->format('H') > 10 ? 2 : ($Date->format('H') > 7 ? 1 : 0)))),
							'year' => $Date->format('Y'),
							'month' => $Date->format('n'), 
							'hour' => $Date->format('G'), 
							'minute' => $Date->format('i'), 
							'count' => 0,
						);

					}

					// Increment the occurrance-counter
					$AccessArray[$Date->getTimestamp()]['count']++;
				} 
			}
			fclose($fh);
		}
	}

	error_log('Done!');

	$fh = fopen("datafile.csv", "w");

	error_log('Sorting data...');

	ksort($AccessArray);

	error_log('Done!');

	error_log('Saving data...');

	// Save the data
	foreach($AccessArray as $Key => $Values) {
		fputcsv($fh, $Values);
	}

	fclose($fh);

	error_log('Done!');

?>