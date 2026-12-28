<?php
$cookieFile = __DIR__ . '/cpanel_cookie.txt';
$token = '/cpsess9517842217';

$ch = curl_init('https://cpanel.shohojkena.com' . $token . '/execute/DomainInfo/domains_data?format=hash');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_TIMEOUT => 20,
]);
$res = curl_exec($ch);
curl_close($ch);
echo json_encode(json_decode((string)$res, true), JSON_PRETTY_PRINT);
