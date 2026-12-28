<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');

require '/home/shohojkena/skinrosy_app/vendor/autoload.php';
$app = require_once '/home/shohojkena/skinrosy_app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

echo "Clearing Cache...\n";
Illuminate\Support\Facades\Cache::flush();
Illuminate\Support\Facades\Cache::forget('site_settings');
echo "Cache flushed.\n";

echo "site_name: " . setting('site_name') . "\n";
echo "meta_title: " . setting('meta_title') . "\n";

// Clear view cache
$viewPath = '/home/shohojkena/skinrosy_app/storage/framework/views';
foreach (glob("$viewPath/*") as $f) {
    if (is_file($f)) @unlink($f);
}
echo "Compiled views deleted.\n";
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'flush_cache.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/flush_cache.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 20,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
