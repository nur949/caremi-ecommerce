<?php
class CP
{
    private string $host = 'cpanel.shohojkena.com';
    private string $user = 'shohojkena';
    private string $pass = 'L!9ghlrmy=e(vde.';
    public string $cookie;
    public string $token = '';

    public function __construct()
    {
        $this->cookie = __DIR__ . '/cptest.txt';
        $ch = curl_init("https://{$this->host}/login/?login_only=1");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['user' => $this->user, 'pass' => $this->pass]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEJAR => $this->cookie,
            CURLOPT_COOKIEFILE => $this->cookie,
            CURLOPT_TIMEOUT => 15,
        ]);
        $res = json_decode((string)curl_exec($ch), true);
        curl_close($ch);
        $this->token = $res['security_token'] ?? '';
    }

    public function call(string $module, string $function, array $params = []): array
    {
        $url = "https://{$this->host}{$this->token}/execute/{$module}/{$function}";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEFILE => $this->cookie,
            CURLOPT_COOKIEJAR => $this->cookie,
            CURLOPT_TIMEOUT => 30,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true) ?: ['raw' => $res];
    }
}

$cp = new CP();
echo "Logged in. Token: {$cp->token}\n";

// Test delsubdomain on caremi.shohojkena.com
$res = $cp->call('SubDomain', 'delsubdomain', ['domain' => 'caremi_shohojkena.com']);
echo "Del subdomain:\n";
print_r($res);
if ($res['status'] == 0) {
    // Try with caremi.shohojkena.com
    $res2 = $cp->call('SubDomain', 'delsubdomain', ['domain' => 'caremi.shohojkena.com']);
    echo "Del subdomain (attempt 2):\n";
    print_r($res2);
}
