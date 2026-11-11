<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buat / reset akun admin. Password diketik (tidak tersimpan di history shell).
Artisan::command('admin:create {email} {--name=Admin} {--password=}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Password (min 8 karakter)');
    if (strlen((string) $password) < 8) {
        return $this->error('Password minimal 8 karakter.');
    }
    $now = now();
    \Illuminate\Support\Facades\DB::table('users')->updateOrInsert(
        ['email' => $email],
        ['name' => $this->option('name'), 'password' => \Illuminate\Support\Facades\Hash::make($password), 'updated_at' => $now, 'created_at' => $now]
    );
    $this->info("Akun admin $email siap.");
})->purpose('Buat atau reset password akun admin');
