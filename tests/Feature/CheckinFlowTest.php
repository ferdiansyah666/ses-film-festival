<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CheckinFlowTest extends TestCase
{
    use RefreshDatabase;

    private function studio(string $name = 'Studio 2'): int
    {
        return DB::table('studios')->where('name', $name)->value('id');
    }

    private function seat(string $label, string $studio = 'Studio 2'): int
    {
        return DB::table('seats')->join('studios', 'studios.id', '=', 'seats.studio_id')->where('studios.name', $studio)
            ->where('row_label', $label[0])->where('seat_number', (int) substr($label, 1))->value('seats.id');
    }

    /** Pesan lewat alur pembeli asli; $paid = true meniru admin menyetujui. Mengembalikan qr_token tiket. */
    private function ticket(string $seat = 'A5', string $studio = 'Studio 2', bool $paid = true, string $id_number = '2026200302'): string
    {
        $this->withSession(['ticket_access' => true])->post('/tickets/book', [
            'student_qty' => 1, 'parents_qty' => 0, 'studio_id' => $this->studio($studio), 'seats' => [$this->seat($seat, $studio)],
            'buyer_name' => 'Budi Santoso', 'buyer_email' => 'budi@example.com', 'buyer_phone' => '081234567890', 'students' => [$id_number],
        ])->assertSessionHasNoErrors();

        $orderId = DB::table('orders')->latest('id')->value('id');
        if ($paid) {
            DB::table('orders')->where('id', $orderId)->update(['status' => 'PAID']);
            DB::table('tickets')->where('order_id', $orderId)->update(['status' => 'VALID']);
        }

        return DB::table('tickets')->where('order_id', $orderId)->value('qr_token');
    }

    private function scan(string $token, int $door = 0, bool $confirm = false, string $mode = 'entry')
    {
        return $this->withSession(['scanner_access' => true])
            ->postJson('/checkin/scan', ['token' => $token, 'studio_id' => $door ?: null, 'mode' => $mode, 'confirm' => $confirm]);
    }

    public function test_scanner_is_closed_until_admin_sets_pin(): void
    {
        $this->get('/checkin')->assertOk()->assertSee('not active yet');
        $this->post('/checkin', ['pin' => '1234'])->assertSessionHasErrors('pin');
    }

    public function test_pin_gate_and_lockout(): void
    {
        DB::table('settings')->where('key', 'scanner_pin_hash')->update(['value' => Hash::make('4321')]);

        $this->get('/checkin')->assertOk()->assertSee('Enter the scanner PIN');
        $this->post('/checkin', ['pin' => 'salah'])->assertSessionHasErrors('pin');
        $this->post('/checkin', ['pin' => '4321'])->assertRedirect('/checkin');
        $this->get('/checkin')->assertOk()->assertSee('Start camera')->assertSee('Studio 3');

        $this->post('/checkin/logout');
        $this->get('/checkin')->assertSee('Enter the scanner PIN');

        for ($i = 0; $i < 10; $i++) {
            $this->post('/checkin', ['pin' => 'salah']);
        }
        $this->post('/checkin', ['pin' => '4321'])->assertSessionHasErrors('pin');
    }

    public function test_scan_requires_pin_session(): void
    {
        $this->postJson('/checkin/scan', ['token' => 'x'])->assertForbidden();
    }

    public function test_scan_only_shows_ticket_and_check_in_needs_the_button(): void
    {
        $token = $this->ticket();

        // scan saja: tampil data, belum tercatat
        $r = $this->scan($token)->assertOk();
        $r->assertJsonPath('result', 'READY')->assertJsonPath('ticket.seat', 'A5')->assertJsonPath('ticket.studio', 'Studio 2')
            ->assertJsonPath('ticket.type', 'Student')->assertJsonPath('stats.0.used', 0);
        $this->assertSame('VALID', DB::table('tickets')->value('status'));

        // tombol Check in
        $this->scan($token, confirm: true)->assertJsonPath('result', 'OK')->assertJsonPath('stats.0.used', 1)->assertJsonPath('stats.0.sold', 1);
        $this->assertSame('USED', DB::table('tickets')->value('status'));
        $firstAt = DB::table('tickets')->value('checked_in_at');

        // masuk ulang: peringatan + tetap boleh, jam masuk pertama tidak berubah, tidak dihitung dua kali
        $this->travel(10)->minutes();
        $this->scan($token)->assertJsonPath('result', 'AGAIN')->assertJsonPath('ticket.entered', date('H:i', strtotime($firstAt)));
        $this->scan($token, confirm: true)->assertJsonPath('result', 'OK')->assertJsonPath('stats.0.used', 1);
        $this->assertSame($firstAt, DB::table('tickets')->value('checked_in_at'));
    }

    public function test_snack_station_gives_one_snack_per_ticket(): void
    {
        $token = $this->ticket('A5', 'Studio 3');

        // tidak wajib check-in masuk dulu, dan pos snack tidak terikat pintu studio
        $this->scan($token, $this->studio('Studio 2'), mode: 'snack')->assertJsonPath('result', 'READY')->assertJsonPath('ticket.snack', null);
        $this->assertNull(DB::table('tickets')->value('snack_at'));

        $this->scan($token, confirm: true, mode: 'snack')->assertJsonPath('result', 'OK')->assertJsonPath('stats.1.snack', 1);
        $at = DB::table('tickets')->value('snack_at');
        $this->assertNotNull($at);
        $this->assertSame('VALID', DB::table('tickets')->value('status')); // snack tidak mencatat masuk

        $this->travel(5)->minutes();
        $this->scan($token, mode: 'snack')->assertJsonPath('result', 'SNACK_TAKEN')->assertJsonPath('ticket.snack', date('H:i', strtotime($at)));
        $this->scan($token, confirm: true, mode: 'snack')->assertJsonPath('result', 'SNACK_TAKEN')->assertJsonPath('stats.1.snack', 1);
        $this->assertSame($at, DB::table('tickets')->value('snack_at'));

        // snack yang sudah diambil tidak menghalangi check-in masuk
        $this->scan($token, confirm: true)->assertJsonPath('result', 'OK');

        $held = $this->ticket('A6', paid: false, id_number: '2026200287');
        $this->scan($held, confirm: true, mode: 'snack')->assertJsonPath('result', 'NOT_PAID');
        $this->assertNull(DB::table('tickets')->where('qr_token', $held)->value('snack_at'));
        $this->scan('x', mode: 'nope')->assertStatus(422);
    }

    public function test_booking_code_lists_seats_for_manual_check_in(): void
    {
        $token = $this->ticket('A5');
        $code = DB::table('orders')->value('booking_code');

        // huruf kecil tetap diterima; belum ada yang tercatat
        $r = $this->scan(strtolower($code))->assertOk()->assertJsonPath('result', 'ORDER')->assertJsonPath('code', $code)
            ->assertJsonPath('tickets.0.seat', 'A5')->assertJsonPath('tickets.0.result', 'READY')->assertJsonPath('tickets.0.token', $token);
        $this->assertSame('VALID', DB::table('tickets')->value('status'));

        // tombol per kursi memakai token dari daftar
        $this->scan($r->json('tickets.0.token'), confirm: true)->assertJsonPath('result', 'OK');
        $this->scan($code)->assertJsonPath('tickets.0.result', 'AGAIN')->assertJsonPath('tickets.0.entered', now()->format('H:i'));
        $this->scan($code, $this->studio('Studio 3'))->assertJsonPath('tickets.0.result', 'WRONG_STUDIO');
        $this->scan($code, mode: 'snack')->assertJsonPath('tickets.0.result', 'READY');

        $this->scan('SFFZZZZZZ')->assertJsonPath('result', 'INVALID');
    }

    public function test_pdf_shows_manual_code(): void
    {
        $this->ticket('A5');
        $o = DB::table('orders')->first();
        $html = view('orders.pdf', ['order' => (object) ((array) $o + ['studio_name' => 'Studio 2', 'studio_time' => '18:30']), 'logo' => '',
            'tickets' => DB::select("SELECT t.*, CONCAT(se.row_label, se.seat_number) AS seat FROM tickets t JOIN seats se ON se.id = t.seat_id")])->render();
        $this->assertStringContainsString('Tell the staff this manual code', $html);
        $this->assertStringContainsString($o->booking_code, $html);
    }

    public function test_unknown_unpaid_and_cancelled_tickets_are_refused(): void
    {
        $this->scan('tidak-ada')->assertJsonPath('result', 'INVALID')->assertJsonPath('ticket', null);

        $held = $this->ticket('A6', paid: false, id_number: '2026200287');
        $this->scan($held, confirm: true)->assertJsonPath('result', 'NOT_PAID');
        $this->assertSame('HELD', DB::table('tickets')->where('qr_token', $held)->value('status'));

        $paid = $this->ticket('A7', id_number: '2026200288');
        DB::table('tickets')->where('qr_token', $paid)->update(['status' => 'RELEASED', 'seat_lock' => null]); // seperti order dibatalkan admin
        $this->scan($paid)->assertJsonPath('result', 'NOT_PAID');
    }

    public function test_wrong_studio_is_warned_and_not_checked_in(): void
    {
        $token = $this->ticket('A5', 'Studio 3');

        $this->scan($token, $this->studio('Studio 2'), confirm: true)->assertJsonPath('result', 'WRONG_STUDIO')->assertJsonPath('ticket.studio', 'Studio 3');
        $this->assertSame('VALID', DB::table('tickets')->value('status')); // masih bisa dipakai di studio yang benar

        $this->scan($token, $this->studio('Studio 3'), confirm: true)->assertJsonPath('result', 'OK');
        $this->assertSame('USED', DB::table('tickets')->value('status'));
    }

    public function test_admin_can_set_scanner_pin(): void
    {
        $admin = \App\Models\User::create(['name' => 'A', 'email' => 'a@ses.test', 'password' => 'rahasia123']);
        $form = ['price_student' => 100000, 'price_parents' => 200000, 'hold_hours' => 6, 'max_parents_qty' => 10, 'bank_info' => '', 'passkey' => ''];

        $this->actingAs($admin)->post('/admin/settings', $form + ['scanner_pin' => '9876'])->assertSessionHas('ok');
        $this->assertTrue(Hash::check('9876', DB::table('settings')->where('key', 'scanner_pin_hash')->value('value')));

        $this->post('/admin/settings', $form + ['scanner_pin' => '']); // kosong = tidak diganti
        $this->assertTrue(Hash::check('9876', DB::table('settings')->where('key', 'scanner_pin_hash')->value('value')));
        $this->get('/admin/settings')->assertOk()->assertSee('Check-in scanner PIN');
    }
}
