<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Siswa Nursery, Reception dan Year 1 ditambahkan. Kelas ini bukan angka, jadi kolom year menyimpan
// label siap tampil ("Year 2", "Nursery", "Reception"). Data baru ada di file terpisah supaya
// migrasi lama (yang membaca students.csv) tidak menggandakan data di database baru.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', fn (Blueprint $t) => $t->string('year', 20)->change());
        DB::statement("UPDATE students SET year = CONCAT('Year ', year)");

        $rows = array_map('str_getcsv', file(database_path('data/students_early_years.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        array_shift($rows); // header
        DB::table('students')->insertOrIgnore(array_map(fn ($r) => ['id_number' => $r[0], 'name' => $r[1], 'year' => $r[2]], $rows));
    }

    public function down(): void {}
};
