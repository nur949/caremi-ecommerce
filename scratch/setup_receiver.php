<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$receiverCode = <<<'EOT'
<?php
header('Content-Type: text/plain');
ini_set('memory_limit', '512M');
set_time_limit(600);

$secret = 'skinrosy_deploy_secret_2026';
if (($_POST['token'] ?? '') !== $secret && ($_GET['token'] ?? '') !== $secret) {
    http_response_code(403);
    die("FORBIDDEN\n");
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'upload';

if ($action === 'upload') {
    $target = $_POST['target'] ?? '';
    if (!in_array($target, ['code', 'public'])) {
        die("Invalid target\n");
    }
    
    $destFile = $target === 'code' ? '/home/shohojkena/skinrosy_code.zip' : '/home/shohojkena/skinrosy_public.zip';
    
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        if (move_uploaded_file($_FILES['file']['tmp_name'], $destFile)) {
            echo "UPLOAD SUCCESS: $destFile (" . filesize($destFile) . " bytes)\n";
        } else {
            echo "MOVE FAILED\n";
        }
    } elseif (isset($_POST['chunk'])) {
        // Chunked append
        $chunk = base64_decode($_POST['chunk']);
        $offset = (int)($_POST['offset'] ?? 0);
        $mode = ($offset === 0) ? 'wb' : 'ab';
        $fp = fopen($destFile, $mode);
        fwrite($fp, $chunk);
        fclose($fp);
        echo "CHUNK WRITTEN: offset $offset, length " . strlen($chunk) . ", current size " . filesize($destFile) . "\n";
    } else {
        echo "NO FILE OR CHUNK PROVIDED\n";
    }
} elseif ($action === 'extract') {
    $target = $_POST['target'] ?? '';
    if ($target === 'code') {
        $zipFile = '/home/shohojkena/skinrosy_code.zip';
        $destDir = '/home/shohojkena/skinrosy_app';
    } elseif ($target === 'public') {
        $zipFile = '/home/shohojkena/skinrosy_public.zip';
        $destDir = '/home/shohojkena/public_html/skinrosy';
    } else {
        die("Invalid target\n");
    }

    if (!file_exists($zipFile)) {
        die("Zip file not found: $zipFile\n");
    }

    $zip = new ZipArchive();
    if ($zip->open($zipFile) === true) {
        $zip->extractTo($destDir);
        $zip->close();
        echo "EXTRACT SUCCESS to $destDir\n";
    } else {
        echo "EXTRACT FAILED for $zipFile\n";
    }
} elseif ($action === 'finalize') {
    // 1. Put production index.php in public_html/skinrosy
    $indexContent = <<<'PHP'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$base = dirname(__DIR__, 2) . '/skinrosy_app';

if (file_exists($maintenance = $base . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base . '/vendor/autoload.php';

$app = require_once $base . '/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
PHP;
    file_put_contents('/home/shohojkena/public_html/skinrosy/index.php', $indexContent);
    echo "index.php configured.\n";

    // 2. Put production .htaccess in public_html/skinrosy
    $htaccessContent = <<<'HTA'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Exclude ACME / SSL validation
    RewriteCond %{REQUEST_URI} ^/\.well-known/ [NC]
    RewriteRule ^ - [L]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

<IfModule LiteSpeed>
    LiteSpeedCache Off
    CacheLookup Off
</IfModule>
HTA;
    file_put_contents('/home/shohojkena/public_html/skinrosy/.htaccess', $htaccessContent);
    echo ".htaccess configured.\n";

    // 3. Setup storage symlink if not exists
    $storageTarget = '/home/shohojkena/skinrosy_app/storage/app/public';
    $storageLink = '/home/shohojkena/public_html/skinrosy/storage';
    if (!is_dir($storageTarget)) {
        mkdir($storageTarget, 0755, true);
    }
    if (file_exists($storageLink) || is_link($storageLink)) {
        @unlink($storageLink);
    }
    if (@symlink($storageTarget, $storageLink)) {
        echo "Storage symlink created.\n";
    } else {
        echo "Symlink creation skipped or not supported.\n";
    }

    // 4. Clean storage cache in skinrosy_app
    $cacheDirs = [
        '/home/shohojkena/skinrosy_app/storage/framework/cache/data',
        '/home/shohojkena/skinrosy_app/storage/framework/views',
        '/home/shohojkena/skinrosy_app/storage/framework/sessions',
        '/home/shohojkena/skinrosy_app/bootstrap/cache',
    ];
    foreach ($cacheDirs as $d) {
        if (!is_dir($d)) {
            mkdir($d, 0775, true);
        } else {
            foreach (glob("$d/*.php") as $f) {
                @unlink($f);
            }
        }
    }
    echo "Framework cache cleared.\n";
}
EOT;

$res = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'upload_receiver.php',
    'content' => $receiverCode,
    'fallback' => 1,
]);
print_r($res);
