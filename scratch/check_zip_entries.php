<?php
$z = new ZipArchive();
$z->open(__DIR__ . '/skinrosy_code.zip');
for ($i=0; $i<15; $i++) {
    echo $z->getNameIndex($i) . "\n";
}
