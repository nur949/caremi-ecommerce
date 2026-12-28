<?php
require 'd:/my project/caremi/vendor/autoload.php';
$app = require 'd:/my project/caremi/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo \App\Http\Controllers\Admin\AppearanceController::adminCss() . "\n";
