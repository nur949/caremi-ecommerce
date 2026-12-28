<?php
$ftp = @ftp_connect('shohojkena.com', 21, 5);
if (!$ftp) {
    echo "FTP connect failed\n";
    exit;
}
echo "FTP connected!\n";

$login = @ftp_login($ftp, 'shohojkena', 'L!9ghlrmy=e(vde.');
if ($login) {
    echo "FTP Login SUCCESSFUL!\n";
    ftp_pasv($ftp, true);
    $list = ftp_nlist($ftp, '.');
    echo "Files in root: " . implode(', ', (array)$list) . "\n";
} else {
    echo "FTP Login FAILED!\n";
}
ftp_close($ftp);
