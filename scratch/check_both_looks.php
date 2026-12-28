<?php
require 'd:/my project/caremi/vendor/autoload.php';
$app = require 'd:/my project/caremi/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$look = \App\Models\Look::first();
echo "Look ID: " . $look->id . "\n";
echo "Title: " . $look->title . "\n";
echo "Subtitle: " . $look->subtitle . "\n";
print_r($look->hotspots);

// Also check live server's look hotspots:
require 'd:/my project/caremi/scratch/CPanel.php';
$cp = new CPanel();
$script = <<<'EOT'
<?php
$pdo = new PDO("mysql:host=localhost;dbname=shohojkena_skinrosy", "shohojkena_skinrosy", "L!9ghlrmy=e(vde.");
$row = $pdo->query("SELECT * FROM looks WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
echo "Remote Look ID: {$row['id']}\n";
echo "Remote Title: {$row['title']}\n";
echo "Remote Hotspots: {$row['hotspots']}\n";
@unlink(__FILE__);
EOT;
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_remote_look.php',
    'content' => $script,
    'fallback' => 1,
]);
$ch = curl_init('https://skinrosy.shohojkena.com/check_remote_look.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$res = curl_exec($ch);
curl_close($ch);
echo "Live Server:\n$res\n";
