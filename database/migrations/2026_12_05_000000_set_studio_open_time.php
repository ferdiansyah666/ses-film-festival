<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kedua studio dibuka jam 18:15 (sebelumnya Studio 2 jam 18:30, Studio 3 jam 18:45).
return new class extends Migration
{
    public function up(): void
    {
        DB::table('studios')->update(['starts_at' => '18:15']);
    }

    public function down(): void {}
};
