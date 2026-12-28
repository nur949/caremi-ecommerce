<?php
function fetch($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $res];
}

$look = fetch('https://skinrosy.shohojkena.com/uploads/looks/skinrosy-glow-routine.webp');
echo "Look image HTTP: {$look['code']} | Size: " . strlen($look['body']) . " bytes\n";

$admin = fetch('https://skinrosy.shohojkena.com/admin/login');
echo "Admin HTTP: {$admin['code']} | Size: " . strlen($admin['body']) . " bytes\n";
echo "Admin has Nur: " . (str_contains($admin['body'], 'github.com/nur949') ? 'YES' : 'NO') . "\n";
echo "Admin has Skin Rosy logo: " . (str_contains($admin['body'], 'skinrosy-logo') ? 'YES' : 'NO') . "\n";
echo "Admin has Faria: " . (stripos($admin['body'], 'faria') !== false ? 'YES' : 'NO') . "\n";

$auth = fetch('https://skinrosy.shohojkena.com/account/login');
echo "Auth HTTP: {$auth['code']} | Size: " . strlen($auth['body']) . " bytes\n";
echo "Auth has auth-card: " . (str_contains($auth['body'], 'auth-card') ? 'YES' : 'NO') . "\n";
echo "Auth has auth-media: " . (str_contains($auth['body'], 'auth-media') ? 'YES' : 'NO') . "\n";
