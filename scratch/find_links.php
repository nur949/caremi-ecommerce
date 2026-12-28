<?php
$res = file_get_contents('https://shohojkena.com/cpanel');
preg_match_all('/<a[^>]+href="([^"]+)"/i', $res, $m);
print_r($m[1]);
