<?php
class CPanel
{
    public string $host = 'cpanel.shohojkena.com';
    public string $user = 'shohojkena';
    public string $pass = 'L!9ghlrmy=e(vde.';
    public string $cookie;
    public string $token = '';

    public function __construct()
    {
        $this->cookie = __DIR__ . '/cpanel_cookie_' . uniqid() . '.txt';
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

    public function uapi(string $module, string $function, array $params = []): array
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
            CURLOPT_TIMEOUT => 40,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true) ?: ['raw' => $res];
    }

    public function api2(string $module, string $function, array $params = []): array
    {
        $params['cpanel_jsonapi_version'] = 2;
        $params['cpanel_jsonapi_module'] = $module;
        $params['cpanel_jsonapi_func'] = $function;
        $url = "https://{$this->host}{$this->token}/json-api/cpanel";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEFILE => $this->cookie,
            CURLOPT_COOKIEJAR => $this->cookie,
            CURLOPT_TIMEOUT => 40,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        return json_decode((string)$res, true) ?: ['raw' => $res];
    }

    public function __destruct()
    {
        if (file_exists($this->cookie)) {
            @unlink($this->cookie);
        }
    }
}
