<?php
$imgPath = 'C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795520224135_fb1effa9.jpg';
$size = getimagesize($imgPath);
echo "Image Size: {$size[0]} x {$size[1]}\n";

// Let's also check the actual look image on the server / local
$lookImg = 'd:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp';
if (file_exists($lookImg)) {
    $lsize = getimagesize($lookImg);
    echo "Current Look Image Size: {$lsize[0]} x {$lsize[1]}\n";
}
