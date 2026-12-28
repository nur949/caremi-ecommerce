<?php
$cookieFile = __DIR__ . '/admin_test_cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// 1. GET login page to obtain CSRF token
$ch = curl_init('https://skinrosy.shohojkena.com/admin/login');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_TIMEOUT => 15,
]);
$html = curl_exec($ch);
curl_close($ch);

preg_match('/name="_token"\s+value="([^"]+)"/', $html, $matches);
$csrfToken = $matches[1] ?? '';
echo "CSRF Token: $csrfToken\n";

if (!$csrfToken) {
    die("Failed to obtain CSRF token\n");
}

// 2. POST login credentials for superadmin@skinsosy.com
$ch = curl_init('https://skinrosy.shohojkena.com/admin/login');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        '_token' => $csrfToken,
        'email' => 'superadmin@skinsosy.com',
        'password' => '#Admin7890',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_TIMEOUT => 20,
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
curl_close($ch);

echo "Login Response:\n";
echo "HTTP: $code | URL: $url\n";
if (str_contains($url, '/admin') && !str_contains($url, '/login')) {
    echo "SUCCESS: Logged in to Admin Dashboard!\n";
} else {
    echo "Snippet:\n" . substr($res, 0, 500) . "\n";
}
