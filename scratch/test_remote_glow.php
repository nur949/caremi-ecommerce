<?php
require 'd:/my project/caremi/scratch/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
$f1 = '/home/shohojkena/public_html/skinrosy/uploads/seed/looks/glow-look.webp';
$f2 = '/home/shohojkena/skinrosy_app/public/uploads/seed/looks/glow-look.webp';
echo "f1 exists: " . (file_exists($f1) ? 'YES' : 'NO') . "\n";
echo "f2 exists: " . (file_exists($f2) ? 'YES' : 'NO') . "\n";
@unlink(__FILE__);
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_glow_look.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/check_glow_look.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$res = curl_exec($ch);
curl_close($ch);
echo "Remote check:\n$res\n";
