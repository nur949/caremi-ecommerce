<?php
$host = 'shohojkena.com';

foreach ([2083 => 'cPanel', 2082 => 'cPanel HTTP', 22 => 'SSH', 21 => 'FTP'] as $port => $name) {
    $fp = @fsockopen($host, $port, $errno, $errstr, 4);
    echo "$name ($port): " . ($fp ? "OPEN" : "CLOSED ($errstr)") . "\n";
    if ($fp) fclose($fp);
}
