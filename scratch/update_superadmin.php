<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$u1 = \App\Models\User::firstOrNew(['email' => 'superadmin@skinsosy.com']);
$u1->name = 'Super Admin';
$u1->password = bcrypt('#Admin7890');
$u1->role_id = null;
$u1->is_admin = true;
$u1->save();

$u2 = \App\Models\User::firstOrNew(['email' => 'superadmin@skinrosy.com']);
$u2->name = 'Super Admin';
$u2->password = bcrypt('#Admin7890');
$u2->role_id = null;
$u2->is_admin = true;
$u2->save();

echo "Superadmin users saved: {$u1->email} (ID: {$u1->id}) and {$u2->email} (ID: {$u2->id})\n";
