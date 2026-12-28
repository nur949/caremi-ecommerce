<?php
require 'd:/my project/caremi/vendor/autoload.php';
$app = require_once 'd:/my project/caremi/bootstrap/app.php';

$res = App\Services\LookLandmarkDetector::detectLandmarks('uploads/looks/skinrosy-glow-routine.webp');
print_r($res);

$look = App\Models\Look::first();
$auto = App\Services\LookLandmarkDetector::autoAssignHotspots($look);
print_r($auto);
