<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Jalan di MySQL (ses_film_festival_test): kunci UNIQUE-NULL & UPDATE JOIN tidak bisa diuji di SQLite.
class TicketFlowTest extends TestCase
{
    use RefreshDatabase;

    private function seat(string $label, string $studio = 'Studio 2'): ?int
    {
        return DB::table('seats')->join('studios', 'studios.id', '=', 'seats.studio_id')
            ->where('studios.name', $studio)
            ->where('row_label', $label[0])->where('seat_number', (int) substr($label, 1))
            ->value('seats.id');
    }

    private function studio(string $name = 'Studio 2'): int
    {
        return DB::table('studios')->where('name', $name)->value('id');
    }

    private function book(array $over = [])
    {
        return $this->withSession(['ticket_access' => true])->post('/tickets/book', array_merge([
            'student_qty' => 1,
            'parents_qty' => 0,
            'studio_id' => $this->studio(),
            'seats' => [$this->seat('A5')],
            'buyer_name' => 'Budi Santoso',
            'buyer_email' => 'budi@example.com',
            'buyer_phone' => '081234567890',
            'students' => ['2026200302'],
        ], $over));
    }

    /** Order Parents saja: jumlah = banyak kursi, wajib pilih 1 anak. */
    private function bookParents(array $seats, array $over = [])
    {
        return $this->book(array_merge(['student_qty' => 0, 'parents_qty' => count($seats), 'seats' => $seats, 'students' => null], $over));
    }

    private function lastOrder()
    {
        return DB::table('orders')->latest('id')->first();
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/about', '/faqs', '/tickets', '/orders'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertSee('Sponsorship')->assertDontSee('Official Video');
        $this->get('/catalogue')->assertNotFound();
    }

    public function test_seat_layout_matches_official_xxi_maps(): void
    {
        // Studio 2: 225 kursi. A-C kursi 1-21, D-M kursi 4-21, tanpa baris I.
        $this->assertSame(225, DB::table('seats')->where('studio_id', $this->studio())->count());
        $this->assertNotNull($this->seat('A1'));
        $this->assertNull($this->seat('D3'));
        $this->assertNotNull($this->seat('D4'));
        $this->assertNotNull($this->seat('M21'));
        $this->assertNull($this->seat('I5'));
        $this->assertNull($this->seat('N1'));

        // Studio 3: 119 kursi. Baris A kursi 1-15, B-J kursi 3-15.
        $this->assertSame(119, DB::table('seats')->where('studio_id', $this->studio('Studio 3'))->count());
        $this->assertNotNull($this->seat('A1', 'Studio 3'));
        $this->assertNull($this->seat('B1', 'Studio 3'));
        $this->assertNotNull($this->seat('J15', 'Studio 3'));
        $this->assertNull($this->seat('K1', 'Studio 3'));
    }

    public function test_nursery_reception_and_year_1_students_are_in_the_roster(): void
    {
        $this->assertSame(128, DB::table('students')->count());
        $this->assertSame('Year 3', DB::table('students')->where('name', 'Guinevere van Eijden')->value('year'));
        $this->assertEqualsCanonicalizing(['Nursery' => 10, 'Reception' => 6, 'Year 1' => 10], DB::table('students')->whereIn('year', ['Nursery', 'Reception', 'Year 1'])->groupBy('year')->pluck(DB::raw('COUNT(*)'), 'year')->all());

        $this->book(['students' => ['2026100067']])->assertSessionHasNoErrors(); // Choi Woo Joo, Nursery
        $this->assertSame('Choi Woo Joo', DB::table('tickets')->value('holder_name'));

        $this->bookParents([$this->seat('B5')], ['child_id_number' => '2024100046'])->assertSessionHasNoErrors(); // Reception
        $this->assertSame('Reception', DB::table('orders')->latest('id')->value('class_name'));
        $this->withSession(['ticket_access' => true])->get('/tickets/book')->assertOk()->assertSee('Nursery'); // roster dikirim ke picker nama
    }

    public function test_student_name_and_class_come_from_roster(): void
    {
        $this->book(['buyer_name' => 'Mama Hugo'])->assertSessionHasNoErrors();
        $o = DB::table('orders')->first();
        $this->assertSame('Hugo Ardana Ng', $o->student_name);
        $this->assertSame('Mama Hugo', $o->buyer_name); // pemesan = yang bayar
        $this->assertSame('Year 2', $o->class_name);
        $this->assertSame('Hugo Ardana Ng', DB::table('tickets')->value('holder_name'));

        $this->book(['students' => ['0000000000'], 'seats' => [$this->seat('A6')]])->assertSessionHasErrors('students.0');
    }

    public function test_order_page_shows_official_bank_account(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $token = DB::table('orders')->value('access_token');
        $this->get("/orders/$token")->assertSee('642 8100 85000')->assertSee('Surabaya European School')->assertSee('OCBC');
    }

    public function test_passkey_gate(): void
    {
        $this->get('/tickets/book')->assertRedirect('/tickets');

        $this->post('/tickets', ['passkey' => 'wrong'])->assertSessionHasErrors('passkey');
        $this->post('/tickets', ['passkey' => 'ses2026', 'type' => 'parents'])->assertRedirect('/tickets/book?type=parents');
        $this->get('/tickets/book')->assertOk()->assertSee('Studio 2')->assertSee('Studio 3')->assertSee('Hugo Ardana Ng');
    }

    public function test_passkey_locks_after_five_wrong_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/tickets', ['passkey' => 'wrong']);
        }
        $this->post('/tickets', ['passkey' => 'ses2026'])->assertSessionHasErrors('passkey');
        $this->assertNull(session('ticket_access'));

        $this->travel(6)->minutes();
        $this->post('/tickets', ['passkey' => 'ses2026'])->assertRedirect('/tickets/book');
    }

    public function test_student_booking_creates_order_and_holds_seat(): void
    {
        $res = $this->book();
        $o = $this->lastOrder();

        $res->assertRedirect("/orders/{$o->access_token}");
        $this->assertSame('PENDING', $o->status);
        $this->assertSame(1, $o->qty);
        $this->assertSame(100000 + $o->unique_code, $o->total_amount);
        $this->assertTrue($o->unique_code >= 1 && $o->unique_code <= 999);
        $this->assertSame('2026200302', DB::table('tickets')->where('order_id', $o->id)->value('id_lock'));
        $this->assertSame($this->seat('A5'), DB::table('tickets')->where('order_id', $o->id)->value('seat_lock'));

        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee($o->booking_code)->assertSee('A5')
            ->assertSee('Rp'.number_format($o->total_amount, 0, ',', '.'));
    }

    public function test_one_student_ticket_per_id_number(): void
    {
        $this->book();
        $this->book(['seats' => [$this->seat('A6')]])->assertSessionHasErrors('students.0');
        $this->assertSame(1, DB::table('orders')->count());
    }

    public function test_seat_cannot_be_taken_twice(): void
    {
        $this->book();
        $this->book(['students' => ['2026200287']])->assertSessionHasErrors('seats');
        // kursi yang sama di studio lain tetap bebas
        $this->book(['students' => ['2026200287'], 'studio_id' => $this->studio('Studio 3'), 'seats' => [$this->seat('A5', 'Studio 3')]])
            ->assertSessionHasNoErrors();
    }

    public function test_race_is_stopped_by_database_lock(): void
    {
        // pesaing menyelinap memegang kursi setelah halaman dibuka: kunci UNIQUE seat_lock yang menolak
        $this->book(['students' => ['2026200288'], 'seats' => [$this->seat('C3')]]);
        DB::table('tickets')->update(['id_lock' => null]); // supaya yang diuji murni kunci kursi
        $this->book(['students' => ['2026200289'], 'seats' => [$this->seat('C3')]])->assertSessionHasErrors('seats');
        $this->assertSame(1, DB::table('orders')->count()); // transaksi gagal di-rollback, tidak ada order yatim
    }

    public function test_invalid_seat_selections_rejected(): void
    {
        $this->book(['seats' => [$this->seat('A5'), $this->seat('A6')]])->assertSessionHasErrors('seats');
        $this->book(['seats' => [$this->seat('A5', 'Studio 3')]])->assertSessionHasErrors('seats');
        $this->book(['seats' => [999999]])->assertSessionHasErrors('seats');

        DB::table('seats')->where('id', $this->seat('A7'))->update(['is_active' => false]);
        $this->book(['seats' => [$this->seat('A7')]])->assertSessionHasErrors('seats');

        $this->book(['students' => ['12345']])->assertSessionHasErrors('students.0');
        $this->book(['student_qty' => 0, 'parents_qty' => 0, 'students' => null])->assertSessionHasErrors('student_qty');
        $this->book(['student_qty' => 6, 'students' => array_fill(0, 6, '2026200302')])->assertSessionHasErrors('student_qty');
        $this->book(['buyer_phone' => 'abc'])->assertSessionHasErrors('buyer_phone');
        $this->assertSame(0, DB::table('orders')->count());
    }

    public function test_parents_booking_multiple_seats_with_child_from_roster(): void
    {
        $seats = [$this->seat('D8'), $this->seat('D9'), $this->seat('D10')];
        $this->bookParents($seats, ['buyer_name' => 'Mama Ayla', 'child_id_number' => '2026200287'])->assertSessionHasNoErrors();

        $o = $this->lastOrder();
        $this->assertSame([0, 3], [$o->student_qty, $o->parents_qty]);
        $this->assertSame(['PARENTS'], DB::table('tickets')->distinct()->pluck('ticket_type')->all());
        $this->assertSame('Mama Ayla', $o->buyer_name);
        $this->assertSame('2026200287', $o->id_number);
        $this->assertNull(DB::table('tickets')->whereNotNull('id_lock')->value('id'));
        $this->assertSame('Ayla Fiona Johnson', $o->student_name);
        $this->assertSame('Year 2', $o->class_name);
        $this->assertSame(3, $o->qty);
        $this->assertSame(600000 + $o->unique_code, $o->total_amount);

        // anak yang sama boleh dipakai di order Parents lain (tidak ada batas 1 per ID)
        $this->bookParents([$this->seat('D11')], ['buyer_name' => 'Papa Ayla', 'child_id_number' => '2026200287'])->assertSessionHasNoErrors();

        $eleven = DB::table('seats')->where('studio_id', $this->studio())->where('row_label', 'E')->limit(11)->pluck('id')->all();
        $this->bookParents($eleven, ['child_id_number' => '2026200287'])->assertSessionHasErrors('parents_qty');
        $this->bookParents([$this->seat('F3')], ['child_id_number' => ''])->assertSessionHasErrors('child_id_number');
        $this->bookParents([$this->seat('F3')], ['child_id_number' => '0000000000'])->assertSessionHasErrors('child_id_number');
        $this->bookParents([$this->seat('F3')], ['buyer_name' => '', 'child_id_number' => '2026200287'])->assertSessionHasErrors('buyer_name');
    }

    public function test_mixed_order_student_and_parents_in_one_transaction(): void
    {
        // kursi dikirim acak: tiket Student tetap dapat kursi paling depan sesuai urutan field
        $seats = [$this->seat('G9'), $this->seat('G5'), $this->seat('G8'), $this->seat('G6'), $this->seat('G7')];
        $this->book(['student_qty' => 2, 'parents_qty' => 3, 'seats' => $seats, 'buyer_name' => 'Mama Hugo',
            'students' => ['2026200302', '2026200287']])->assertSessionHasNoErrors();

        $o = $this->lastOrder();
        $this->assertSame([2, 3, 5], [$o->student_qty, $o->parents_qty, $o->qty]);
        $this->assertSame(2 * 100000 + 3 * 200000 + $o->unique_code, $o->total_amount);
        $this->assertSame('Hugo Ardana Ng', $o->student_name);

        $t = DB::table('tickets')->join('seats', 'seats.id', '=', 'tickets.seat_id')->where('order_id', $o->id)
            ->orderBy('seats.col_pos')->get(['seat_number', 'ticket_type', 'price', 'id_lock', 'holder_name']);
        $this->assertSame([5, 'STUDENT', 100000, '2026200302', 'Hugo Ardana Ng'], array_values((array) $t[0]));
        $this->assertSame([6, 'STUDENT', 100000, '2026200287', 'Ayla Fiona Johnson'], array_values((array) $t[1]));
        $this->assertSame([7, 'PARENTS', 200000, null, 'Mama Hugo'], array_values((array) $t[2]));

        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('2 Student, 3 Parents')
            ->assertSee('Ayla Fiona Johnson')->assertSee('2 × Rp100.000 Student + 3 × Rp200.000 Parents');

        // siswa yang sama tidak boleh dobel dalam 1 order, dan siswa yang sudah punya tiket ditolak di order lain
        $this->book(['student_qty' => 2, 'seats' => [$this->seat('H5'), $this->seat('H6')], 'students' => ['2026200288', '2026200288']])
            ->assertSessionHasErrors('students.1');
        $this->book(['student_qty' => 2, 'seats' => [$this->seat('H5'), $this->seat('H6')], 'students' => ['2026200288', '2026200287']])
            ->assertSessionHasErrors('students.1');
        // jumlah kursi wajib = jumlah tiket, jumlah nama wajib = jumlah tiket Student
        $this->book(['student_qty' => 1, 'parents_qty' => 1, 'seats' => [$this->seat('H5')]])->assertSessionHasErrors('seats');
        $this->book(['student_qty' => 2, 'seats' => [$this->seat('H5'), $this->seat('H6')]])->assertSessionHasErrors('students');
        $this->assertSame(1, DB::table('orders')->count());
    }

    public function test_unpaid_order_expires_and_releases_seat_and_id_number(): void
    {
        $this->book();
        $o = $this->lastOrder();

        $this->travel(6)->hours();
        $this->travel(1)->minutes();
        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('Expired');

        $this->assertSame('EXPIRED', DB::table('orders')->value('status'));
        $this->assertNull(DB::table('tickets')->value('id_lock'));
        $this->assertSame('RELEASED', DB::table('tickets')->value('status'));
        $this->book()->assertSessionHasNoErrors(); // ID Number & kursi bisa dipakai lagi
    }

    public function test_receipt_upload_moves_to_verification_and_stops_expiry(): void
    {
        Storage::fake('local');
        $this->book();
        $o = $this->lastOrder();

        $this->post("/orders/{$o->access_token}/proof", ['proof' => UploadedFile::fake()->create('a.exe', 10)])->assertSessionHasErrors('proof');
        $this->post("/orders/{$o->access_token}/proof", ['proof' => UploadedFile::fake()->image('receipt.jpg')])->assertSessionHasNoErrors();

        $o = $this->lastOrder();
        $this->assertSame('WAITING_VERIFY', $o->status);
        Storage::disk('local')->assertExists($o->proof_path);

        $this->travel(7)->hours();
        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('Receipt received');
        $this->assertSame('WAITING_VERIFY', $this->lastOrder()->status);
        $this->assertSame($this->seat('A5'), DB::table('tickets')->value('seat_lock'));
    }

    public function test_receipt_rejected_after_expiry(): void
    {
        Storage::fake('local');
        $this->book();
        $o = $this->lastOrder();
        $this->travel(7)->hours();

        $this->post("/orders/{$o->access_token}/proof", ['proof' => UploadedFile::fake()->image('r.png')])->assertSessionHasErrors('proof');
        $this->assertSame('EXPIRED', $this->lastOrder()->status);
        $this->assertSame([], Storage::disk('local')->allFiles('proofs'));
    }

    public function test_paid_order_shows_qr_tickets(): void
    {
        $this->book();
        $o = $this->lastOrder();
        DB::table('orders')->update(['status' => 'PAID']);
        DB::table('tickets')->update(['status' => 'VALID']);

        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('<svg', false)->assertSee('Seat A5');
    }

    public function test_pdf_only_for_paid_order(): void
    {
        $this->book();
        $o = $this->lastOrder();
        $this->get("/orders/{$o->access_token}/pdf")->assertNotFound(); // belum lunas

        DB::table('orders')->update(['status' => 'PAID']);
        DB::table('tickets')->update(['status' => 'VALID']);
        $res = $this->get("/orders/{$o->access_token}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_find_order_by_email_and_phone(): void
    {
        $this->book();
        $o = $this->lastOrder();

        // format nomor beda (+62 / 62 / 0) dianggap sama, huruf besar-kecil email diabaikan
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890'] as $phone) {
            $this->post('/orders', ['buyer_email' => 'BUDI@example.com', 'buyer_phone' => $phone])
                ->assertRedirect("/orders/{$o->access_token}");
        }
        // salah satu tidak cocok = tidak ketemu
        $this->post('/orders', ['buyer_email' => 'budi@example.com', 'buyer_phone' => '081200000000'])->assertSessionHasErrors('buyer_email');
        $this->post('/orders', ['buyer_email' => 'other@example.com', 'buyer_phone' => '081234567890'])->assertSessionHasErrors('buyer_email');
        $this->get('/orders/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_find_order_lists_several_orders_for_same_buyer(): void
    {
        $this->book();
        $this->book(['seats' => [$this->seat('A6')], 'students' => ['2026200287']]);
        $this->book(['seats' => [$this->seat('A7')], 'students' => ['2026200288'], 'buyer_phone' => '082026200290']); // nomor lain

        $res = $this->post('/orders', ['buyer_email' => 'budi@example.com', 'buyer_phone' => '081234567890']);
        $res->assertOk()->assertSee('A5')->assertSee('A6')->assertDontSee('A7');
        $this->assertSame(3, DB::table('orders')->count());
    }

    public function test_find_order_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/orders', ['buyer_email' => 'x@example.com', 'buyer_phone' => '081200000000']);
        }
        $this->book();
        $this->post('/orders', ['buyer_email' => 'budi@example.com', 'buyer_phone' => '081234567890'])->assertSessionHasErrors('buyer_email');
    }
}
