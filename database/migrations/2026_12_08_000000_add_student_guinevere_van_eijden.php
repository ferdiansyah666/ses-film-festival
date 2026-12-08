<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Satu siswa Year 3 tambahan. Nomor ID di bawah ACAK (belum ada NISN asli); ganti lewat migrasi baru kalau NISN asli sudah ada.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('students')->insertOrIgnore(['id_number' => '2026200843', 'name' => 'Guinevere van Eijden', 'year' => 'Year 3']);
    }

    public function down(): void {}
};
