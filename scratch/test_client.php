<?php
class CPanelClient
{
    private string $host = 'cpanel.shohojkena.com';
    private string $user = 'shohojkena';
    private string $pass = 'L!9ghlrmy=e(vde.';
    public string $token = '';
    public string $cookieFile;

    public function __construct()
    {
        $this->cookieFile = __DIR__ . '/cp_cookie.txt';
        if (file_exists($this->cookieFile)) {
            unlink($this->cookieFile);
        }
        $this->login();
    }

    public function login(): bool
    {
        $ch = curl_init("https://{$this->host}/login/?login_only=1");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'user' => $this->user,
                'pass' => $this->pass,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $body = substr((string)$raw, $headerSize);
        curl_close($ch);

        $json = json_decode($body, true);
        if (!empty($json['security_token'])) {
            $this->token = $json['security_token'];
            return true;
        }
        return false;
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
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_TIMEOUT => 30,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true) ?: ['raw' => $res];
    }
}

$client = new CPanelClient();
echo "Logged in with token: {$client->token}\n";

$res = $client->call('DomainInfo', 'list_domains');
print_r($res);
