<?php
$username = 'shohojkena';
$password = 'L!9ghlrmy=e(vde.';

// Test cPanel UAPI call
$ch = curl_init('https://shohojkena.com:2083/execute/SubDomain/get_user_subdomains');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_USERPWD => "$username:$password",
    CURLOPT_TIMEOUT => 10,
]);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "cPanel UAPI HTTP Code: $httpCode\n";
echo "Response: " . substr((string)$res, 0, 500) . "\n";
