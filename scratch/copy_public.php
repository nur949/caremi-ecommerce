<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
set_time_limit(300);

function copyDir($src, $dst) {
    if (!is_dir($dst)) {
        mkdir($dst, 0755, true);
    }
    $dir = opendir($src);
    $count = 0;
    while (($file = readdir($dir)) !== false) {
        if ($file === '.' || $file === '..') continue;
        $srcPath = "$src/$file";
        $dstPath = "$dst/$file";
        if (is_dir($srcPath)) {
            $count += copyDir($srcPath, $dstPath);
        } else {
            copy($srcPath, $dstPath);
            $count++;
        }
    }
    closedir($dir);
    return $count;
}

$src = '/home/shohojkena/caremi_public';
$dst = '/home/shohojkena/public_html/skinrosy';

echo "Copying from $src to $dst...\n";
$copied = copyDir($src, $dst);
echo "Copied $copied files successfully!\n";
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'run_copy_public.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/run_copy_public.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 60,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
