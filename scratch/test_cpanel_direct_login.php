<?php
$ch = curl_init('https://cpanel.shohojkena.com/login/?login_only=1');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'user' => 'shohojkena',
        'pass' => 'L!9ghlrmy=e(vde.',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_COOKIEJAR => __DIR__ . '/cpanel_cookie.txt',
    CURLOPT_COOKIEFILE => __DIR__ . '/cpanel_cookie.txt',
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: $res\n";
