<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Koreksi: kedua studio dibuka jam 18:00 (bukan 18:15). Migrasi 18:15 sudah di-push, jadi dibuat migrasi baru.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('studios')->update(['starts_at' => '18:00']);
    }

    public function down(): void {}
};
