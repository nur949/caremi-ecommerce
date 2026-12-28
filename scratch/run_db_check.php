<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');

require '/home/shohojkena/skinrosy_app/vendor/autoload.php';
$app = require_once '/home/shohojkena/skinrosy_app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

echo "DB Config:\n";
print_r(config('database.connections.mysql'));

$row = Illuminate\Support\Facades\DB::table('settings')->where('key', 'site_name')->first();
echo "Settings site_name row:\n";
print_r($row);
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_db_config.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/check_db_config.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 20,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
