<?php
$ch = curl_init('https://shohojkena.com:2083/');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HEADER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_COOKIEJAR => __DIR__ . '/cookie.txt',
    CURLOPT_COOKIEFILE => __DIR__ . '/cookie.txt',
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);

echo substr((string)$res, 0, 1500) . "\n";
