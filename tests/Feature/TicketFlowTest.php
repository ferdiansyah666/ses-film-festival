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
            'type' => 'student',
            'studio_id' => $this->studio(),
            'seats' => [$this->seat('A5')],
            'buyer_name' => 'Budi Santoso',
            'buyer_email' => 'budi@example.com',
            'buyer_phone' => '081234567890',
            'id_number' => '2026200302',
        ], $over));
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

    public function test_student_name_and_class_come_from_roster(): void
    {
        $this->book(['id_number' => '2026200302', 'buyer_name' => 'Mama Hugo'])->assertSessionHasNoErrors();
        $o = DB::table('orders')->first();
        $this->assertSame('Hugo Ardana Ng', $o->student_name);
        $this->assertSame('Hugo Ardana Ng', $o->buyer_name);
        $this->assertSame('Year 2', $o->class_name);

        $this->book(['id_number' => '0000000000', 'seats' => [$this->seat('A6')]])->assertSessionHasErrors('id_number');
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
        $this->assertSame('2026200302', $o->id_lock);
        $this->assertSame($this->seat('A5'), DB::table('tickets')->where('order_id', $o->id)->value('seat_lock'));

        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee($o->booking_code)->assertSee('A5')
            ->assertSee('Rp'.number_format($o->total_amount, 0, ',', '.'));
    }

    public function test_one_student_ticket_per_id_number(): void
    {
        $this->book();
        $this->book(['seats' => [$this->seat('A6')]])->assertSessionHasErrors('id_number');
        $this->assertSame(1, DB::table('orders')->count());
    }

    public function test_seat_cannot_be_taken_twice(): void
    {
        $this->book();
        $this->book(['id_number' => '2026200287'])->assertSessionHasErrors('seats');
        // kursi yang sama di studio lain tetap bebas
        $this->book(['id_number' => '2026200287', 'studio_id' => $this->studio('Studio 3'), 'seats' => [$this->seat('A5', 'Studio 3')]])
            ->assertSessionHasNoErrors();
    }

    public function test_race_is_stopped_by_database_lock(): void
    {
        // pesaing menyelinap memegang kursi setelah halaman dibuka: kunci UNIQUE seat_lock yang menolak
        $this->book(['id_number' => '2026200288', 'seats' => [$this->seat('C3')]]);
        DB::table('orders')->update(['id_lock' => null]); // supaya yang diuji murni kunci kursi
        $this->book(['id_number' => '2026200289', 'seats' => [$this->seat('C3')]])->assertSessionHasErrors('seats');
        $this->assertSame(1, DB::table('orders')->count()); // transaksi gagal di-rollback, tidak ada order yatim
    }

    public function test_invalid_seat_selections_rejected(): void
    {
        $this->book(['seats' => [$this->seat('A5'), $this->seat('A6')]])->assertSessionHasErrors('seats');
        $this->book(['seats' => [$this->seat('A5', 'Studio 3')]])->assertSessionHasErrors('seats');
        $this->book(['seats' => [999999]])->assertSessionHasErrors('seats');

        DB::table('seats')->where('id', $this->seat('A7'))->update(['is_active' => false]);
        $this->book(['seats' => [$this->seat('A7')]])->assertSessionHasErrors('seats');

        $this->book(['id_number' => '12345'])->assertSessionHasErrors('id_number');
        $this->book(['buyer_phone' => 'abc'])->assertSessionHasErrors('buyer_phone');
        $this->assertSame(0, DB::table('orders')->count());
    }

    public function test_parents_booking_multiple_seats_with_child_from_roster(): void
    {
        $seats = [$this->seat('D8'), $this->seat('D9'), $this->seat('D10')];
        $this->book(['type' => 'parents', 'seats' => $seats, 'buyer_name' => 'Mama Ayla', 'child_id_number' => '2026200287'])->assertSessionHasNoErrors();

        $o = $this->lastOrder();
        $this->assertSame('PARENTS', $o->ticket_type);
        $this->assertSame('Mama Ayla', $o->buyer_name);
        $this->assertSame('2026200287', $o->id_number);
        $this->assertNull($o->id_lock);
        $this->assertSame('Ayla Fiona Johnson', $o->student_name);
        $this->assertSame('Year 2', $o->class_name);
        $this->assertSame(3, $o->qty);
        $this->assertSame(600000 + $o->unique_code, $o->total_amount);

        // anak yang sama boleh dipakai di order Parents lain (tidak ada batas 1 per ID)
        $this->book(['type' => 'parents', 'seats' => [$this->seat('D11')], 'buyer_name' => 'Papa Ayla', 'child_id_number' => '2026200287'])->assertSessionHasNoErrors();

        $eleven = DB::table('seats')->where('studio_id', $this->studio())->where('row_label', 'E')->limit(11)->pluck('id')->all();
        $this->book(['type' => 'parents', 'seats' => $eleven, 'child_id_number' => '2026200287'])->assertSessionHasErrors('seats');
        $this->book(['type' => 'parents', 'seats' => [$this->seat('F3')], 'child_id_number' => ''])->assertSessionHasErrors('child_id_number');
        $this->book(['type' => 'parents', 'seats' => [$this->seat('F3')], 'child_id_number' => '0000000000'])->assertSessionHasErrors('child_id_number');
        $this->book(['type' => 'parents', 'seats' => [$this->seat('F3')], 'buyer_name' => '', 'child_id_number' => '2026200287'])->assertSessionHasErrors('buyer_name');
    }

    public function test_unpaid_order_expires_and_releases_seat_and_id_number(): void
    {
        $this->book();
        $o = $this->lastOrder();

        $this->travel(6)->hours();
        $this->travel(1)->minutes();
        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('Expired');

        $this->assertSame('EXPIRED', DB::table('orders')->value('status'));
        $this->assertNull(DB::table('orders')->value('id_lock'));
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
        $this->book(['seats' => [$this->seat('A6')], 'id_number' => '2026200287']);
        $this->book(['seats' => [$this->seat('A7')], 'id_number' => '2026200288', 'buyer_phone' => '082026200290']); // nomor lain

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
