<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 64)->primary();
            $t->text('value');
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('studios', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50)->unique();
            $t->string('starts_at', 5); // jam mulai, info saja (mis. 18:30)
            $t->timestamps();
        });

        Schema::create('seats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('studio_id')->constrained();
            $t->string('row_label', 3);
            $t->unsignedTinyInteger('seat_number');
            $t->unsignedSmallInteger('col_pos'); // posisi kolom di denah, loncat 1 = lorong
            $t->boolean('is_active')->default(true); // false = ditahan panitia / tidak dijual
            $t->unique(['studio_id', 'row_label', 'seat_number']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('booking_code', 12)->unique();
            $t->char('access_token', 40)->unique(); // dipakai di URL halaman status, bukan booking_code
            $t->enum('ticket_type', ['STUDENT', 'PARENTS']);
            $t->string('buyer_name', 100);
            $t->string('buyer_phone', 20);
            $t->string('buyer_email', 120);
            $t->char('nisn', 10)->nullable()->index();   // STUDENT saja
            $t->string('student_name', 100);              // STUDENT: nama sendiri, PARENTS: nama anak
            $t->string('class_name', 20)->nullable();
            $t->foreignId('studio_id')->constrained();
            $t->unsignedTinyInteger('qty');
            $t->unsignedInteger('unit_price');
            $t->unsignedSmallInteger('unique_code');     // 3 digit di nominal transfer
            $t->unsignedInteger('total_amount');
            $t->enum('status', ['PENDING', 'WAITING_VERIFY', 'PAID', 'REJECTED', 'EXPIRED', 'CANCELLED'])->default('PENDING');
            $t->dateTime('expires_at');
            $t->string('proof_path')->nullable();
            $t->dateTime('proof_uploaded_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users');
            $t->dateTime('verified_at')->nullable();
            $t->string('reject_reason')->nullable();
            // = nisn selama order STUDENT aktif, NULL saat expired/cancelled. UNIQUE = 1 tiket per NISN.
            $t->char('nisn_lock', 10)->nullable()->unique();
            $t->timestamps();
            $t->index(['status', 'expires_at']);
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('seat_id')->constrained();
            $t->char('qr_token', 32)->unique();
            $t->string('holder_name', 100);
            $t->enum('status', ['HELD', 'VALID', 'USED', 'RELEASED'])->default('HELD');
            // = seat_id selama tiket aktif, NULL saat RELEASED. UNIQUE = anti kursi dobel.
            $t->unsignedBigInteger('seat_lock')->nullable()->unique();
            $t->dateTime('checked_in_at')->nullable();
            $t->timestamps();
        });

        $now = now();
        DB::table('settings')->insert([
            ['key' => 'price_student', 'value' => '100000', 'updated_at' => $now],
            ['key' => 'price_parents', 'value' => '200000', 'updated_at' => $now],
            ['key' => 'hold_hours', 'value' => '6', 'updated_at' => $now],
            ['key' => 'max_parents_qty', 'value' => '10', 'updated_at' => $now],
            ['key' => 'bank_info', 'value' => '', 'updated_at' => $now], // diisi admin: bank, no. rekening, atas nama
            ['key' => 'passkey_hash', 'value' => Hash::make('ses2026'), 'updated_at' => $now],
        ]);

        // Denah dari screenshot TIX ID Pakuwon Mall XXI: baris A-H,J (tanpa I), kursi 1-15,
        // lorong setelah kursi 7, kursi 1-2 baris B-J tidak ada. Studio 2 & 3 dianggap sama.
        foreach (['Studio 2' => '18:30', 'Studio 3' => '18:45'] as $name => $time) {
            $studioId = DB::table('studios')->insertGetId(['name' => $name, 'starts_at' => $time, 'created_at' => $now, 'updated_at' => $now]);
            $rows = [];
            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J'] as $row) {
                for ($n = $row === 'A' ? 1 : 3; $n <= 15; $n++) {
                    $rows[] = ['studio_id' => $studioId, 'row_label' => $row, 'seat_number' => $n, 'col_pos' => $n > 7 ? $n + 1 : $n];
                }
            }
            DB::table('seats')->insert($rows);
        }
    }

    public function down(): void
    {
        foreach (['tickets', 'orders', 'seats', 'studios', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
