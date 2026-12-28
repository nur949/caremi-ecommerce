<?php
$html = file_get_contents('https://skinrosy.shohojkena.com/');
preg_match('/<a[^>]+class="logo"[^>]*>(.*?)<\/a>/s', $html, $m);
echo "LOGO HTML:\n" . ($m[0] ?? 'NOT FOUND') . "\n\n";
preg_match('/<title>(.*?)<\/title>/s', $html, $t);
echo "TITLE: " . ($t[0] ?? 'NOT FOUND') . "\n";
