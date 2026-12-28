<?php
$userImg = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795524758177_69625da6.jpg');
$siteImg = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');

$uw = imagesx($userImg);
$uh = imagesy($userImg);
$sw = imagesx($siteImg);
$sh = imagesy($siteImg);

// Let's sample a 30x30 block from the center of userImg (the nose/eye area)
// and find its match in siteImg!
$sample = imagecreatetruecolor(30, 30);
imagecopy($sample, $userImg, 0, 0, (int)($uw*0.5), (int)($uh*0.4), 30, 30);

// Let's see if siteImg matches when resized or if userImg was cropped from the rendered web page:
echo "Checking rendered web page style:\n";
