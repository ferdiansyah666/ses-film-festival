<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Rekening resmi SES (dari "SES_Bank Payment_Cetak A5.pdf"). Hanya mengisi kalau masih kosong,
// jadi tidak menimpa kalau admin sudah mengubahnya di menu Pengaturan.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'bank_info')->where('value', '')->update([
            'value' => "Bank: PT. Bank OCBC, Tbk.\nAccount number: 642 8100 85000\nAccount name: Surabaya European School\nSwift code: NISPIDJA\nBank address: Jl. Ciliwung no 14, Darmo, Surabaya",
            'updated_at' => now(),
        ]);
    }

    public function down(): void {}
};
