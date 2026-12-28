<?php
require_once __DIR__ . '/CPanel.php';

$cp = new CPanel();
if (empty($cp->token)) {
    echo "Login failed!\n";
    exit(1);
}
echo "Logged in, token: {$cp->token}\n";

$adminCssPath = dirname(__DIR__) . '/public/assets/admin/admin.css';
$adminCssContent = file_get_contents($adminCssPath);
echo "admin.css size: " . strlen($adminCssContent) . " bytes\n";

$targets = [
    [
        'dir' => '/home/shohojkena/public_html/skinrosy/assets/admin',
        'file' => 'admin.css',
    ],
    [
        'dir' => '/home/shohojkena/skinrosy_app/public/assets/admin',
        'file' => 'admin.css',
    ],
];

foreach ($targets as $t) {
    echo "Uploading {$t['file']} to {$t['dir']}...\n";
    $res = $cp->uapi('Fileman', 'save_file_content', [
        'dir' => $t['dir'],
        'file' => $t['file'],
        'content' => $adminCssContent,
        'fallback' => 1,
    ]);
    echo "  Status: " . ($res['status'] ?? 0) . " | Errors: " . json_encode($res['errors'] ?? null) . "\n";
}

// Clear compiled views on remote
$clearScript = <<<'EOT'
<?php
header('Content-Type: text/plain');
$viewDir = '/home/shohojkena/skinrosy_app/storage/framework/views';
$count = 0;
foreach (glob("$viewDir/*") as $vf) {
    if (is_file($vf)) {
        @unlink($vf);
        $count++;
    }
}
echo "Cleared $count views.\n";
@unlink(__FILE__);
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'clear_views.php',
    'content' => $clearScript,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/clear_views.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 20,
]);
$out = curl_exec($ch);
curl_close($ch);
echo "Remote view clear output: $out\n";

echo "Admin CSS Deployment complete!\n";
