<?php
$imgPath = 'd:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.jpg';
$size = getimagesize($imgPath);
echo "Width: {$size[0]}, Height: {$size[1]}\n";
