<?php
$ch = curl_init('https://shohojkena.com/cpanel');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 10,
]);
$res = curl_exec($ch);
curl_close($ch);
echo substr((string)$res, 0, 800) . "\n";
