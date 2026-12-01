<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::create(['name' => 'Panitia', 'email' => 'admin@ses.test', 'password' => 'rahasia123']);
    }

    private function seat(string $label, string $studio = 'Studio 2'): int
    {
        return DB::table('seats')->join('studios', 'studios.id', '=', 'seats.studio_id')->where('studios.name', $studio)
            ->where('row_label', $label[0])->where('seat_number', (int) substr($label, 1))->value('seats.id');
    }

    /** Pesan Student lewat alur pembeli asli, opsional sampai upload bukti. Mengembalikan order. */
    private function order(string $seat = 'A5', string $id_number = '2026200302', bool $upload = true)
    {
        $this->withSession(['ticket_access' => true])->post('/tickets/book', [
            'student_qty' => 1, 'parents_qty' => 0, 'studio_id' => DB::table('studios')->where('name', 'Studio 2')->value('id'),
            'seats' => [$this->seat($seat)], 'buyer_name' => 'Budi', 'buyer_email' => 'budi@example.com',
            'buyer_phone' => '081234567890', 'students' => [$id_number],
        ])->assertSessionHasNoErrors();
        $o = DB::table('orders')->latest('id')->first();
        if ($upload) {
            $this->post("/orders/{$o->access_token}/proof", ['proof' => UploadedFile::fake()->image('r.jpg')]);
        }

        return DB::table('orders')->find($o->id);
    }

    public function test_admin_pages_require_login(): void
    {
        foreach (['/admin', '/admin/orders', '/admin/seats', '/admin/settings', '/admin/orders/export'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/orders/1/approve')->assertRedirect('/admin/login');
    }

    public function test_login_and_lockout(): void
    {
        $this->post('/admin/login', ['email' => 'admin@ses.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@ses.test', 'password' => 'rahasia123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/admin/logout');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@ses.test', 'password' => 'salah']);
        }
        $this->post('/admin/login', ['email' => 'admin@ses.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_all_admin_pages_render(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk()->assertSee($o->booking_code)->assertSee('Studio 3');
        $this->get('/admin/orders?q='.$o->total_amount)->assertOk()->assertSee($o->booking_code)->assertSee('A5');
        $this->get('/admin/orders?status=PAID')->assertOk()->assertDontSee($o->booking_code);
        $this->get("/admin/orders/{$o->id}")->assertOk()->assertSee('Approve payment');
        $this->get("/admin/orders/{$o->id}/proof")->assertOk();
        $this->get('/admin/seats')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/orders/999')->assertNotFound();
    }

    public function test_approve_activates_tickets_once(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/approve")->assertSessionHas('ok');

        $this->assertSame('PAID', DB::table('orders')->value('status'));
        $this->assertSame($this->admin->id, DB::table('orders')->value('verified_by'));
        $this->assertSame('VALID', DB::table('tickets')->value('status'));

        // klik kedua / admin lain: ditolak, data tidak berubah
        $this->post("/admin/orders/{$o->id}/approve")->assertSessionHas('err');
        $this->get("/orders/{$o->access_token}")->assertSee('<svg', false);
    }

    public function test_whatsapp_button_only_after_approve_with_prefilled_link(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->get("/admin/orders/{$o->id}")->assertDontSee('Notify via WhatsApp');

        $this->post("/admin/orders/{$o->id}/approve");
        $this->get("/admin/orders/{$o->id}")->assertSee('Notify via WhatsApp')
            ->assertSee('https://wa.me/6281234567890?text=', false)->assertSee(rawurlencode($o->access_token), false);
    }

    public function test_admin_can_check_in_inside_panel_without_pin(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/approve");
        $qr = DB::table('tickets')->value('qr_token');

        $this->get('/admin/checkin')->assertOk()->assertSee('Start camera')->assertSee('Snack');
        $this->postJson('/checkin/scan', ['token' => $qr])->assertOk()->assertJsonPath('result', 'READY');
        $this->postJson('/checkin/scan', ['token' => $qr, 'confirm' => true])->assertJsonPath('result', 'OK');
        $this->postJson('/checkin/scan', ['token' => $qr])->assertJsonPath('result', 'AGAIN');
        $this->postJson('/checkin/scan', ['token' => $qr, 'mode' => 'snack', 'confirm' => true])->assertJsonPath('result', 'OK');
        $this->get("/admin/orders/{$o->id}")->assertSee('<th>Snack</th>', false);

        auth()->logout();
        $this->flushSession();
        $this->postJson('/checkin/scan', ['token' => $qr])->assertForbidden(); // tanpa PIN dan tanpa login tetap ditolak
        $this->get('/admin/checkin')->assertRedirect('/admin/login');
    }

    public function test_pending_order_without_receipt_cannot_be_approved(): void
    {
        $o = $this->order(upload: false);
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/approve")->assertSessionHas('err');
        $this->assertSame('PENDING', DB::table('orders')->value('status'));
    }

    public function test_reject_lets_buyer_reupload_and_keeps_seat(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/reject", ['reason' => ''])->assertSessionHasErrors('reason');

        $this->travel(5)->hours(); // mendekati batas lama; tolak memberi batas waktu baru
        $this->post("/admin/orders/{$o->id}/reject", ['reason' => 'Nominal tidak sesuai'])->assertSessionHas('ok');
        $row = DB::table('orders')->find($o->id);
        $this->assertSame('PENDING', $row->status);
        $this->assertTrue(now()->addHours(5)->lt($row->expires_at));

        $this->travel(2)->hours(); // batas lama sudah lewat, order tetap hidup
        $this->get("/orders/{$o->access_token}")->assertOk()->assertSee('Nominal tidak sesuai');
        $this->assertSame($this->seat('A5'), DB::table('tickets')->value('seat_lock'));

        $this->post("/orders/{$o->access_token}/proof", ['proof' => UploadedFile::fake()->image('r2.jpg')])->assertSessionHasNoErrors();
        $row = DB::table('orders')->find($o->id);
        $this->assertSame('WAITING_VERIFY', $row->status);
        $this->assertNull($row->reject_reason);
    }

    public function test_rejected_order_expires_if_not_reuploaded(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/reject", ['reason' => 'Buram']);
        $this->travel(7)->hours();
        $this->get('/admin');
        $this->assertSame('EXPIRED', DB::table('orders')->value('status'));
        $this->assertNull(DB::table('tickets')->value('seat_lock'));
    }

    public function test_receipts_feed_for_chrome_notifications(): void
    {
        $this->actingAs($this->admin);
        $since = $this->getJson('/admin/receipts')->assertOk()->assertJsonCount(0, 'items')->json('now'); // tab baru dibuka: tanpa riwayat

        $o = $this->order(); // pembeli upload bukti
        $this->getJson('/admin/receipts?since='.urlencode($since))->assertOk()
            ->assertJsonPath('items.0.code', $o->booking_code)->assertJsonPath('items.0.url', route('admin.orders.show', $o->id));

        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/approve");
        $this->getJson('/admin/receipts?since='.urlencode($since))->assertJsonCount(0, 'items'); // sudah diproses, tidak dinotifikasi
        $this->getJson('/admin/receipts?since=abc')->assertStatus(422);
        auth()->logout();
        $this->getJson('/admin/receipts')->assertUnauthorized();
    }

    public function test_cancel_releases_seat_and_id_number_even_when_paid(): void
    {
        $o = $this->order();
        $this->actingAs($this->admin)->post("/admin/orders/{$o->id}/approve");
        $this->post("/admin/orders/{$o->id}/cancel")->assertSessionHas('ok');

        $row = DB::table('orders')->find($o->id);
        $this->assertSame('CANCELLED', $row->status);
        $this->assertNull(DB::table('tickets')->value('id_lock'));
        $this->assertSame('RELEASED', DB::table('tickets')->value('status'));
        $this->assertNull(DB::table('tickets')->value('seat_lock'));
        $this->post("/admin/orders/{$o->id}/cancel")->assertSessionHas('err');

        // ID Number dan kursi yang sama bisa dipesan lagi
        $this->order();
        $this->assertSame(2, DB::table('orders')->count());
    }

    public function test_blocking_seats_hides_them_from_buyers_but_skips_held_seats(): void
    {
        $this->order('A5', upload: false);
        $studio = DB::table('studios')->where('name', 'Studio 2')->value('id');

        $this->actingAs($this->admin)->post('/admin/seats', [
            'studio_id' => $studio, 'blocked' => [$this->seat('A1'), $this->seat('A2'), $this->seat('A5')],
        ])->assertSessionHas('ok');

        $this->assertSame(0, DB::table('seats')->where('id', $this->seat('A1'))->value('is_active'));
        $this->assertSame(1, DB::table('seats')->where('id', $this->seat('A5'))->value('is_active')); // dipegang order, tidak diubah
        $this->assertSame(1, DB::table('seats')->where('id', $this->seat('A1', 'Studio 3'))->value('is_active'));

        $this->withSession(['ticket_access' => true])->post('/tickets/book', [
            'student_qty' => 1, 'parents_qty' => 0, 'studio_id' => $studio, 'seats' => [$this->seat('A1')], 'buyer_name' => 'X',
            'buyer_email' => 'x@example.com', 'buyer_phone' => '081234567890', 'students' => ['2026200290'],
        ])->assertSessionHasErrors('seats');

        // buka lagi
        $this->post('/admin/seats', ['studio_id' => $studio, 'blocked' => [$this->seat('A2')]]);
        $this->assertSame(1, DB::table('seats')->where('id', $this->seat('A1'))->value('is_active'));
        $this->assertSame(0, DB::table('seats')->where('id', $this->seat('A2'))->value('is_active'));
    }

    public function test_settings_update_prices_bank_and_passkey(): void
    {
        $this->actingAs($this->admin)->post('/admin/settings', [
            'price_student' => 120000, 'price_parents' => 250000, 'hold_hours' => 12, 'max_parents_qty' => 4,
            'bank_info' => "BCA 123\na.n. SES", 'passkey' => 'baru2026',
        ])->assertSessionHas('ok');

        $s = DB::table('settings')->pluck('value', 'key');
        $this->assertSame('120000', $s['price_student']);
        $this->assertSame('4', $s['max_parents_qty']);
        $this->assertTrue(Hash::check('baru2026', $s['passkey_hash']));

        // kosongkan passkey = tidak diganti
        $this->post('/admin/settings', [
            'price_student' => 120000, 'price_parents' => 250000, 'hold_hours' => 12, 'max_parents_qty' => 4, 'bank_info' => '', 'passkey' => '',
        ]);
        $this->assertTrue(Hash::check('baru2026', DB::table('settings')->where('key', 'passkey_hash')->value('value')));

        $this->post('/admin/settings', ['price_student' => -1])->assertSessionHasErrors(['price_student', 'price_parents']);

        // dipakai oleh alur pembeli
        $this->post('/admin/logout');
        $this->post('/tickets', ['passkey' => 'ses2026'])->assertSessionHasErrors('passkey');
        $this->post('/tickets', ['passkey' => 'baru2026'])->assertRedirect('/tickets/book');
    }

    public function test_export_csv(): void
    {
        $o = $this->order();
        $res = $this->actingAs($this->admin)->get('/admin/orders/export?status=WAITING_VERIFY');
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString($o->booking_code, $csv);
        $this->assertStringContainsString('A5', $csv);
    }

    public function test_admin_create_command(): void
    {
        $this->artisan('admin:create', ['email' => 'baru@ses.test'])->expectsQuestion('Password (min 8 characters)', 'passwordku1')->assertSuccessful();
        $this->assertTrue(Hash::check('passwordku1', DB::table('users')->where('email', 'baru@ses.test')->value('password')));
    }
}
