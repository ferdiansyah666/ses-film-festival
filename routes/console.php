<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Create / reset the admin account. The password is typed in (not kept in shell history).
Artisan::command('admin:create {email} {--name=Admin} {--password=}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Password (min 8 characters)');
    if (strlen((string) $password) < 8) {
        return $this->error('Password must be at least 8 characters.');
    }
    $now = now();
    \Illuminate\Support\Facades\DB::table('users')->updateOrInsert(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => \Illuminate\Support\Facades\Hash::make($password), 'updated_at' => $now, 'created_at' => $now]
    );
    $this->info("Admin account $email is ready.");
})->purpose('Create or reset the admin account password');
