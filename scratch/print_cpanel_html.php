<?php
$res = file_get_contents('https://shohojkena.com/cpanel');
echo substr($res, 2000, 2500) . "\n";
