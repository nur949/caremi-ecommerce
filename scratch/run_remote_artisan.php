<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');

require '/home/shohojkena/skinrosy_app/vendor/autoload.php';
$app = require_once '/home/shohojkena/skinrosy_app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

echo "Running optimize:clear...\n";
$status = $kernel->call('optimize:clear');
echo $kernel->output();

echo "\nRunning view:clear...\n";
$kernel->call('view:clear');
echo $kernel->output();

echo "\nRunning cache:clear...\n";
$kernel->call('cache:clear');
echo $kernel->output();

echo "\nDone!\n";
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'artisan_clear.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/artisan_clear.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 30,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
