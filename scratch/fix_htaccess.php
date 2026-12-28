<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

// 1. Put .htaccess in /home/shohojkena/public_html/skinrosy/
$skinrosyHtaccess = <<<EOT
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Exclude ACME / SSL validation
    RewriteCond %{REQUEST_URI} ^/\.well-known/ [NC]
    RewriteRule ^ - [L]

    # Handle Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
EOT;

$res1 = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => '.htaccess',
    'content' => $skinrosyHtaccess,
    'fallback' => 1,
]);
echo "Skinrosy .htaccess:\n";
print_r($res1);

// 2. Also update parent /home/shohojkena/public_html/.htaccess to explicitly exempt skinrosy
$parentHtaccess = $cp->uapi('Fileman', 'get_file_content', [
    'dir' => '/home/shohojkena/public_html',
    'file' => '.htaccess',
]);
$content = $parentHtaccess['data']['content'] ?? '';

if (!str_contains($content, 'skinrosy.shohojkena.com')) {
    $insert = <<<EOT

    # skinrosy.shohojkena.com
    RewriteCond %{HTTP_HOST} ^(www\.)?skinrosy\.shohojkena\.com$ [NC]
    RewriteRule ^ - [L]

EOT;
    $newContent = preg_replace('/(RewriteEngine On)/i', "$1\n" . $insert, $content, 1);
    $res2 = $cp->uapi('Fileman', 'save_file_content', [
        'dir' => '/home/shohojkena/public_html',
        'file' => '.htaccess',
        'content' => $newContent,
        'fallback' => 1,
    ]);
    echo "Parent .htaccess updated:\n";
    print_r($res2);
} else {
    echo "Parent .htaccess already has skinrosy exemption.\n";
}
