<?php

/*
| One-off: downloads the Pexels photos and videos listed in data/caremi.php into
| public/uploads/seed. Run from the project root: php database/seeders/fetch-caremi-media.php
| Each photo is saved twice as WebP: <key>.webp (1400px wide, natural ratio) and
| <key>-sq.webp (800 x 800 centre crop for product and tile cards).
*/

$data = require __DIR__.'/data/caremi.php';
$root = dirname(__DIR__, 2).'/public/uploads/seed';
@mkdir("$root/photos", 0775, true);
@mkdir("$root/reels", 0775, true);

$ctx = stream_context_create(['http' => ['timeout' => 60, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
$get = function (string $url) use ($ctx): ?string {
    for ($try = 0; $try < 3; $try++) {
        $body = @file_get_contents($url, false, $ctx);
        if ($body) {
            return $body;
        }
        sleep(2);
    }
    return null;
};

$photos = $data['photos'] + $data['editorial'];
foreach ($photos as $key => $id) {
    $slug = str_replace(':', '-', $key);
    $big = "$root/photos/$slug.webp";
    $sq = "$root/photos/$slug-sq.webp";
    if (is_file($big) && is_file($sq)) {
        continue;
    }
    $raw = $get("https://images.pexels.com/photos/$id/pexels-photo-$id.jpeg?auto=compress&cs=tinysrgb&w=1400");
    if (! $raw || ! ($img = @imagecreatefromstring($raw))) {
        fwrite(STDERR, "failed $key ($id)\n");
        continue;
    }
    imagewebp($img, $big, 80);

    $w = imagesx($img);
    $h = imagesy($img);
    $side = min($w, $h);
    $crop = imagecreatetruecolor(800, 800);
    imagecopyresampled($crop, $img, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), 800, 800, $side, $side);
    imagewebp($crop, $sq, 80);
    echo "photo $key\n";
}

foreach ($data['reels'] as [$title, , , , $vid, $file, $poster]) {
    $mp4 = "$root/reels/$vid.mp4";
    if (! is_file($mp4) && ($body = $get("https://videos.pexels.com/video-files/$vid/$vid-$file.mp4"))) {
        file_put_contents($mp4, $body);
        echo "video $vid\n";
    }
    $jpg = "$root/reels/$vid.webp";
    if (! is_file($jpg) && ($raw = $get("https://images.pexels.com/videos/$vid/$poster?auto=compress&cs=tinysrgb&w=720&h=1280&fit=crop")) && ($img = @imagecreatefromstring($raw))) {
        imagewebp($img, $jpg, 80);
    }
}

echo "done\n";
