<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

// 1. Upload updated files
$filesToUpload = [
    [
        'local' => 'd:/my project/caremi/app/Models/Reel.php',
        'dir' => '/home/shohojkena/skinrosy_app/app/Models',
        'file' => 'Reel.php',
    ],
    [
        'local' => 'd:/my project/caremi/app/Services/LookLandmarkDetector.php',
        'dir' => '/home/shohojkena/skinrosy_app/app/Services',
        'file' => 'LookLandmarkDetector.php',
    ],
    [
        'local' => 'd:/my project/caremi/resources/views/site/partials/home-reel.blade.php',
        'dir' => '/home/shohojkena/skinrosy_app/resources/views/site/partials',
        'file' => 'home-reel.blade.php',
    ],
    [
        'local' => 'd:/my project/caremi/resources/views/site/partials/reel-card.blade.php',
        'dir' => '/home/shohojkena/skinrosy_app/resources/views/site/partials',
        'file' => 'reel-card.blade.php',
    ],
    [
        'local' => 'd:/my project/caremi/public/assets/site/ui.js',
        'dir' => '/home/shohojkena/public_html/skinrosy/assets/site',
        'file' => 'ui.js',
    ],
];

foreach ($filesToUpload as $f) {
    echo "Uploading {$f['file']} to {$f['dir']}...\n";
    $content = file_get_contents($f['local']);
    $res = $cp->uapi('Fileman', 'save_file_content', [
        'dir' => $f['dir'],
        'file' => $f['file'],
        'content' => $content,
        'fallback' => 1,
    ]);
    echo "  Status: " . ($res['status'] ?? 0) . "\n";
}

// 2. Put runner script to update DB and clear cache
$dbScript = <<<'EOT'
<?php
header('Content-Type: text/plain');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=shohojkena_skinrosy", "shohojkena_skinrosy", "L!9ghlrmy=e(vde.", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Update hotspots
    $hotspots = json_encode([
        ['product_id' => 138, 'x' => 50.5, 'y' => 38.0],
        ['product_id' => 122, 'x' => 39.5, 'y' => 48.5],
        ['product_id' => 140, 'x' => 48.0, 'y' => 58.5],
        ['product_id' => 137, 'x' => 61.5, 'y' => 70.0],
    ]);
    $pdo->prepare("UPDATE looks SET hotspots = ? WHERE id = 1")->execute([$hotspots]);
    echo "Look #1 hotspots updated successfully.\n";

    // Update Reel #7
    $pdo->prepare("UPDATE reels SET youtube_url = NULL WHERE id = 7")->execute();
    echo "Reel #7 youtube_url cleared (will play local video).\n";

    // Clear compiled views
    $viewDir = '/home/shohojkena/skinrosy_app/storage/framework/views';
    foreach (glob("$viewDir/*") as $vf) {
        if (is_file($vf)) @unlink($vf);
    }
    echo "Compiled views cleared.\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
@unlink(__FILE__);
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'apply_updates.php',
    'content' => $dbScript,
    'fallback' => 1,
]);

// 3. Trigger updates
$ch = curl_init('https://skinrosy.shohojkena.com/apply_updates.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 20,
]);
$out = curl_exec($ch);
curl_close($ch);
echo "Runner output:\n$out\n";
