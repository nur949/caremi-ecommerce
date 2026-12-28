<?php
$im = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');
imagejpeg($im, 'd:/my project/caremi/scratch/current_look.jpg', 80);
echo "Exported current_look.jpg\n";
