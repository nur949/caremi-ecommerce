<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
function cleanBackslashFiles($dir) {
    $count = 0;
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        if (str_contains($item, '\\')) {
            $path = "$dir/$item";
            if (is_dir($path)) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
            $count++;
        }
    }
    return $count;
}

$c1 = cleanBackslashFiles('/home/shohojkena/skinrosy_app');
$c2 = cleanBackslashFiles('/home/shohojkena/public_html/skinrosy');
echo "Deleted $c1 backslash files from skinrosy_app, $c2 from skinrosy.\n";
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'clean_slash.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/clean_slash.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 30,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
