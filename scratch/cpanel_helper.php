<?php
class CPanel
{
    private string $host = 'cpanel.shohojkena.com';
    private string $user = 'shohojkena';
    private string $pass = 'L!9ghlrmy=e(vde.';
    private string $cookieFile;
    private string $token = '';

    public function __construct()
    {
        $this->cookieFile = __DIR__ . '/cpanel_session.txt';
        $this->login();
    }

    public function login(): bool
    {
        $ch = curl_init("https://{$this->host}/login/?login_only=1");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['user' => $this->user, 'pass' => $this->pass]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 15,
        ]);
        $res = json_decode((string)curl_exec($ch), true);
        curl_close($ch);

        if (!empty($res['security_token'])) {
            $this->token = $res['security_token'];
            return true;
        }
        return false;
    }

    public function uapi(string $module, string $function, array $params = []): array
    {
        $url = "https://{$this->host}{$this->token}/execute/{$module}/{$function}";
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_TIMEOUT => 25,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true) ?: ['raw' => $res];
    }
}

$cp = new CPanel();
$info = $cp->uapi('DomainInfo', 'list_domains');
print_r($info);
