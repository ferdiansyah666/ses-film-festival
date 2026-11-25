<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Denah resmi Pakuwon Mall XXI-2 (PDF dari panitia): 225 kursi. Studio 3 sudah benar (119), tidak diubah.
return new class extends Migration
{
    public function up(): void
    {
        $studioId = DB::table('studios')->where('name', 'Studio 2')->value('id');
        $used = DB::table('tickets')->join('seats', 'seats.id', '=', 'tickets.seat_id')->where('seats.studio_id', $studioId)->exists();
        if ($used) {
            throw new RuntimeException('Studio 2 sudah punya tiket, ganti denah manual agar order tidak rusak.');
        }

        DB::table('seats')->where('studio_id', $studioId)->delete();
        $rows = [];
        // Baris A-M tanpa I. A-C kursi 1-21, D-M kursi 4-21. Lorong setelah kursi 5 dan 17 (col_pos loncat 1).
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L', 'M'] as $row) {
            for ($n = in_array($row, ['A', 'B', 'C']) ? 1 : 4; $n <= 21; $n++) {
                $rows[] = ['studio_id' => $studioId, 'row_label' => $row, 'seat_number' => $n, 'col_pos' => $n + ($n > 5) + ($n > 17)];
            }
        }
        DB::table('seats')->insert($rows);
    }

    public function down(): void {}
};
