<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NISN diganti ID Number SES. Daftar siswa resmi (database/data/students.csv) jadi acuan tiket Student.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $t) {
            $t->string('id_number', 20)->primary();
            $t->string('name', 100);
            $t->unsignedTinyInteger('year');
        });

        $rows = array_map('str_getcsv', file(database_path('data/students.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        array_shift($rows); // header
        DB::table('students')->insert(array_map(fn ($r) => ['id_number' => $r[0], 'name' => $r[1], 'year' => (int) $r[2]], $rows));

        // Ubah nama kolom + lebarkan (ID Number tidak selalu 10 digit). Nama index ikut diganti
        // karena pesan error unik MySQL memuat nama index (dipakai TicketController).
        Schema::table('orders', function (Blueprint $t) {
            $t->renameColumn('nisn', 'id_number');
            $t->renameColumn('nisn_lock', 'id_lock');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('id_number', 20)->nullable()->change();
            $t->string('id_lock', 20)->nullable()->change();
            $t->renameIndex('orders_nisn_index', 'orders_id_number_index');
            $t->renameIndex('orders_nisn_lock_unique', 'orders_id_lock_unique');
        });
    }

    public function down(): void {}
};
