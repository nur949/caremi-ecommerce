<?php
$cookieFile = __DIR__ . '/cpanel_cookie.txt';
$token = '/cpsess9517842217'; // From login response

function cpanelApi(string $module, string $function, array $params = [], string $token = '', string $cookieFile = '') {
    $url = 'https://cpanel.shohojkena.com' . $token . '/execute/' . $module . '/' . $function;
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_TIMEOUT => 20,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode((string)$res, true);
}

$domains = cpanelApi('DomainInfo', 'list_domains', [], $token, $cookieFile);
echo "Domains:\n" . json_encode($domains, JSON_PRETTY_PRINT) . "\n";
