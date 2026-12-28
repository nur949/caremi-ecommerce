<?php
function testUrl($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return ['code' => $code, 'url' => $finalUrl, 'body' => $res];
}

echo "Testing Homepage...\n";
$home = testUrl('https://skinrosy.shohojkena.com');
echo "Home: HTTP {$home['code']} | Final URL: {$home['url']} | Size: " . strlen($home['body']) . "\n";
if (str_contains($home['body'], 'Skin Rosy')) {
    echo "  [OK] Found 'Skin Rosy' on homepage\n";
} else {
    echo "  [WARN] 'Skin Rosy' not found in snippet:\n" . substr($home['body'], 0, 500) . "\n";
}

echo "\nTesting Admin Login...\n";
$admin = testUrl('https://skinrosy.shohojkena.com/admin/login');
echo "Admin: HTTP {$admin['code']} | Final URL: {$admin['url']} | Size: " . strlen($admin['body']) . "\n";
if (str_contains($admin['body'], 'Skin Rosy') || str_contains($admin['body'], 'superadmin') || str_contains($admin['body'], 'login')) {
    echo "  [OK] Admin page loaded successfully\n";
} else {
    echo "  [WARN] Admin page snippet:\n" . substr($admin['body'], 0, 500) . "\n";
}

echo "\nTesting Customer Login...\n";
$auth = testUrl('https://skinrosy.shohojkena.com/account/login');
echo "Auth: HTTP {$auth['code']} | Final URL: {$auth['url']} | Size: " . strlen($auth['body']) . "\n";
