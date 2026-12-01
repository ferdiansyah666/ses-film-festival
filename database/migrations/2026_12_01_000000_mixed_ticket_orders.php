<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Satu order boleh campur tiket Student + Parents. Tipe, harga dan siswa pindah ke tiap tiket;
// kunci "1 siswa 1 tiket Student" (id_lock) pindah dari orders ke tickets.
// orders.id_number/student_name/class_name tetap = anak acuan order (siswa pertama, atau anak pilihan order Parents saja).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $t) {
            $t->enum('ticket_type', ['STUDENT', 'PARENTS'])->default('PARENTS')->after('seat_id');
            $t->unsignedInteger('price')->default(0)->after('ticket_type');
            $t->string('id_number', 20)->nullable()->after('price'); // tiket Student: siswanya
            $t->string('id_lock', 20)->nullable()->unique()->after('id_number'); // NULL saat tiket dilepas
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedTinyInteger('student_qty')->default(0)->after('qty');
            $t->unsignedTinyInteger('parents_qty')->default(0)->after('student_qty');
        });

        DB::update('UPDATE tickets t JOIN orders o ON o.id = t.order_id SET t.ticket_type = o.ticket_type, t.price = o.unit_price');
        DB::update("UPDATE tickets t JOIN orders o ON o.id = t.order_id SET t.id_number = o.id_number, t.id_lock = o.id_lock WHERE o.ticket_type = 'STUDENT'");
        DB::update("UPDATE orders SET student_qty = IF(ticket_type = 'STUDENT', qty, 0), parents_qty = IF(ticket_type = 'PARENTS', qty, 0)");

        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique('orders_id_lock_unique');
            $t->dropColumn(['ticket_type', 'unit_price', 'id_lock']);
        });
    }

    public function down(): void {}
};
