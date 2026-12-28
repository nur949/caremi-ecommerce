<?php
$rootDir = 'd:/my project/caremi';
$scratchDir = 'd:/my project/caremi/scratch';

// 1. Build Production .env
$prodEnv = <<<EOT
APP_NAME="Skin Rosy"
APP_ENV=production
APP_KEY=base64:Cnb9mvOeKhlxLmXUUBu5kMEHTodhJefceZD7nfPpGa0=
APP_DEBUG=false
APP_URL=https://skinrosy.shohojkena.com
APP_TIMEZONE=Asia/Dhaka
ADMIN_PATH=admin

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=shohojkena_skinrosy
DB_USERNAME=shohojkena_skinrosy
DB_PASSWORD=L!9ghlrmy=e(vde.

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync

CACHE_STORE=file

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=mail.shohojkena.com
MAIL_PORT=465
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="no-reply@skinrosy.shohojkena.com"
MAIL_FROM_NAME="\${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="\${APP_NAME}"
EOT;

file_put_contents("$scratchDir/prod.env", $prodEnv);

// 2. Build Code Zip
$codeZipPath = "$scratchDir/skinrosy_code.zip";
if (file_exists($codeZipPath)) unlink($codeZipPath);

$zip = new ZipArchive();
if ($zip->open($codeZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Cannot create $codeZipPath\n");
}

$zip->addFile("$scratchDir/prod.env", '.env');
$zip->addFile("$rootDir/artisan", 'artisan');
$zip->addFile("$rootDir/composer.json", 'composer.json');

function addDirToZip($dir, $zip, $baseLen) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($files as $file) {
        $filePath = str_replace('\\', '/', $file->getRealPath());
        $localPath = substr($filePath, $baseLen + 1);
        if ($file->isDir()) {
            $zip->addEmptyDir($localPath);
        } else {
            $zip->addFile($filePath, $localPath);
        }
    }
}

foreach (['app', 'config', 'database', 'resources', 'routes'] as $folder) {
    addDirToZip("$rootDir/$folder", $zip, strlen($rootDir));
}

// Add bootstrap specifically (excluding cache)
$zip->addFile("$rootDir/bootstrap/app.php", 'bootstrap/app.php');
$zip->addFile("$rootDir/bootstrap/providers.php", 'bootstrap/providers.php');
$zip->close();
echo "Code zip created: " . filesize($codeZipPath) . " bytes\n";

// 3. Build Public Zip (assets + uploads + images)
$publicZipPath = "$scratchDir/skinrosy_public.zip";
if (file_exists($publicZipPath)) unlink($publicZipPath);

$pzip = new ZipArchive();
if ($pzip->open($publicZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Cannot create $publicZipPath\n");
}

foreach (['assets', 'uploads', 'images'] as $folder) {
    if (is_dir("$rootDir/public/$folder")) {
        addDirToZip("$rootDir/public/$folder", $pzip, strlen("$rootDir/public"));
    }
}

foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'robots.txt'] as $file) {
    if (file_exists("$rootDir/public/$file")) {
        $pzip->addFile("$rootDir/public/$file", $file);
    }
}

$pzip->close();
echo "Public zip created: " . filesize($publicZipPath) . " bytes\n";
