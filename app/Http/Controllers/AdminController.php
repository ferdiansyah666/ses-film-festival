<?php

namespace App\Http\Controllers;

use App\Support\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public const STATUS = [
        'WAITING_VERIFY' => 'Needs verification',
        'PENDING' => 'Awaiting payment',
        'PAID' => 'Paid',
        'EXPIRED' => 'Expired',
        'CANCELLED' => 'Cancelled',
    ];

    // ---------------------------------------------------------------- login

    public function loginForm()
    {
        return Auth::check() ? redirect()->route('admin.dashboard') : view('admin.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'admin-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        if (! Auth::attempt($cred, true)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    // ---------------------------------------------------------------- dashboard

    public function dashboard()
    {
        Booking::sweepExpired();

        $counts = collect(DB::select('SELECT status, COUNT(*) n FROM orders GROUP BY status'))->pluck('n', 'status');
        $revenue = (int) DB::table('orders')->where('status', 'PAID')->sum('total_amount');

        // kursi per studio: terjual (VALID/USED), ditahan (HELD), ditutup panitia (is_active=0)
        $studios = DB::select(
            "SELECT s.id, s.name, s.starts_at,
                    (SELECT COUNT(*) FROM seats se WHERE se.studio_id = s.id) AS total,
                    (SELECT COUNT(*) FROM seats se WHERE se.studio_id = s.id AND se.is_active = 0) AS blocked,
                    SUM(t.status IN ('VALID','USED')) AS sold,
                    SUM(t.status = 'HELD') AS held,
                    SUM(t.status = 'USED') AS checked_in
             FROM studios s
             LEFT JOIN seats se ON se.studio_id = s.id
             LEFT JOIN tickets t ON t.seat_id = se.id AND t.seat_lock IS NOT NULL
             GROUP BY s.id, s.name, s.starts_at ORDER BY s.id"
        );

        $queue = DB::select(
            "SELECT o.id, o.booking_code, o.buyer_name, o.student_qty, o.parents_qty, o.qty, o.total_amount, o.proof_uploaded_at, s.name AS studio
             FROM orders o JOIN studios s ON s.id = o.studio_id
             WHERE o.status = 'WAITING_VERIFY' ORDER BY o.proof_uploaded_at"
        );

        // kursi yang dipesan per hari, 14 hari terakhir (order hidup saja: bukan kedaluwarsa/batal)
        $start = now()->subDays(13)->startOfDay();
        $perDay = DB::table('orders')->whereIn('status', ['PENDING', 'WAITING_VERIFY', 'PAID'])->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS d, SUM(qty) AS q')->groupBy('d')->pluck('q', 'd');
        $days = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            $days[] = ['label' => $day->format('j'), 'q' => (int) ($perDay[$day->toDateString()] ?? 0)];
        }

        $types = (array) DB::table('orders')->whereIn('status', ['PENDING', 'WAITING_VERIFY', 'PAID'])
            ->selectRaw('COALESCE(SUM(student_qty), 0) AS STUDENT, COALESCE(SUM(parents_qty), 0) AS PARENTS')->first();

        return view('admin.dashboard', compact('counts', 'revenue', 'studios', 'queue', 'days', 'types'));
    }

    // Dipanggil layout admin tiap 20 detik: bukti transfer yang masuk sejak `since` -> notifikasi Chrome.
    // Tanpa `since` (tab pertama kali dibuka) cuma mengembalikan waktu sekarang, jadi bukti lama tidak dinotifikasi.
    // `>=` supaya upload di detik yang sama tidak terlewat; duplikat disaring browser lewat `key`.
    public function receipts(Request $request)
    {
        $since = $request->validate(['since' => 'nullable|date_format:Y-m-d H:i:s'])['since'] ?? null;
        $now = now()->toDateTimeString();
        $items = $since ? DB::select(
            "SELECT id, booking_code, buyer_name, proof_uploaded_at FROM orders
             WHERE status = 'WAITING_VERIFY' AND proof_uploaded_at >= ? AND proof_uploaded_at <= ?
             ORDER BY proof_uploaded_at LIMIT 20",
            [$since, $now],
        ) : [];

        return response()->json(['now' => $now, 'items' => array_map(fn ($o) => [
            'key' => $o->id.'@'.$o->proof_uploaded_at,
            'code' => $o->booking_code,
            'name' => $o->buyer_name,
            'url' => route('admin.orders.show', $o->id),
        ], $items)]);
    }

    // ---------------------------------------------------------------- daftar & detail order

    private function ordersQuery(Request $request)
    {
        $q = DB::table('orders as o')->join('studios as s', 's.id', '=', 'o.studio_id')
            ->select('o.*', 's.name as studio')
            ->selectRaw("(SELECT GROUP_CONCAT(CONCAT(se.row_label, se.seat_number) ORDER BY se.row_label, se.seat_number SEPARATOR ', ')
                          FROM tickets t JOIN seats se ON se.id = t.seat_id WHERE t.order_id = o.id) AS seats");

        if (isset(self::STATUS[$request->query('status')])) {
            $q->where('o.status', $request->query('status'));
        }
        if ($type = $request->query('type')) {
            $q->where($type === 'PARENTS' ? 'o.parents_qty' : 'o.student_qty', '>', 0); // order yang memuat tiket tipe itu
        }
        if ($search = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('o.booking_code', 'like', "%$search%")
                ->orWhere('o.buyer_name', 'like', "%$search%")
                ->orWhere('o.buyer_email', 'like', "%$search%")
                ->orWhere('o.buyer_phone', 'like', "%$search%")
                ->orWhere('o.student_name', 'like', "%$search%")
                ->orWhere('o.id_number', 'like', "%$search%")
                ->orWhere('o.total_amount', $search)); // cari pakai nominal transfer di mutasi bank
        }

        return $q->orderByDesc('o.id');
    }

    public function orders(Request $request)
    {
        Booking::sweepExpired();

        return view('admin.orders', [
            'orders' => $this->ordersQuery($request)->paginate(50)->withQueryString(),
        ]);
    }

    public function export(Request $request)
    {
        Booking::sweepExpired();
        $rows = $this->ordersQuery($request)
            ->selectRaw("(SELECT GROUP_CONCAT(CONCAT(t.holder_name, ' (', t.id_number, ')') ORDER BY t.id SEPARATOR ', ')
                          FROM tickets t WHERE t.order_id = o.id AND t.ticket_type = 'STUDENT') AS students")->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel baca UTF-8
            fputcsv($out, ['Code', 'Status', 'Student tickets', 'Parents tickets', 'Buyer name', 'Email', 'WhatsApp', 'Students (ID Number)', 'Child (Parents only)', 'Class', 'Studio', 'Seats', 'Qty', 'Total', 'Created', 'Verified']);
            foreach ($rows as $o) {
                fputcsv($out, [$o->booking_code, self::STATUS[$o->status] ?? $o->status, $o->student_qty, $o->parents_qty, $o->buyer_name, $o->buyer_email,
                    $o->buyer_phone, $o->students, $o->student_qty ? '' : $o->student_name, $o->class_name, $o->studio, $o->seats, $o->qty, $o->total_amount,
                    $o->created_at, $o->verified_at]);
            }
            fclose($out);
        }, 'orders-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(int $id)
    {
        Booking::sweepExpired();

        $order = DB::selectOne(
            'SELECT o.*, s.name AS studio, u.name AS verifier
             FROM orders o JOIN studios s ON s.id = o.studio_id LEFT JOIN users u ON u.id = o.verified_by WHERE o.id = ?',
            [$id]
        );
        abort_unless($order, 404);

        $tickets = DB::select(
            'SELECT t.status, t.checked_in_at, t.snack_at, t.ticket_type, t.price, t.holder_name, t.id_number, st.year, CONCAT(se.row_label, se.seat_number) AS seat
             FROM tickets t JOIN seats se ON se.id = t.seat_id LEFT JOIN students st ON st.id_number = t.id_number
             WHERE t.order_id = ? ORDER BY t.ticket_type, se.row_label, se.col_pos',
            [$id]
        );

        return view('admin.order', ['order' => $order, 'tickets' => $tickets, 'statuses' => self::STATUS]);
    }

    public function proof(int $id)
    {
        $path = DB::table('orders')->where('id', $id)->value('proof_path');
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path);
    }

    // ---------------------------------------------------------------- aksi verifikasi
    // Semua UPDATE bersyarat status, jadi klik ganda / dua admin bersamaan tidak bisa merusak data.

    public function approve(int $id)
    {
        $now = now();
        $ok = DB::transaction(function () use ($id, $now) {
            $ok = DB::update(
                "UPDATE orders SET status = 'PAID', verified_by = ?, verified_at = ?, reject_reason = NULL, updated_at = ?
                 WHERE id = ? AND status = 'WAITING_VERIFY'",
                [Auth::id(), $now, $now, $id]
            );
            if ($ok) {
                DB::update("UPDATE tickets SET status = 'VALID', updated_at = ? WHERE order_id = ? AND status = 'HELD'", [$now, $id]);
            }

            return $ok;
        });

        return back()->with($ok ? 'ok' : 'err', $ok ? 'Payment approved, QR tickets are active.' : 'This order is not waiting for verification.');
    }

    // Tolak = bukti tidak valid. Order balik ke "menunggu bayar" dengan batas waktu baru,
    // kursi tetap ditahan, pembeli lihat alasannya dan bisa upload ulang. Tidak upload = kedaluwarsa otomatis.
    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'required|string|max:200'], [], ['reason' => 'reason']);
        $now = now();

        $ok = DB::update(
            "UPDATE orders SET status = 'PENDING', reject_reason = ?, expires_at = ?, verified_by = ?, verified_at = ?, updated_at = ?
             WHERE id = ? AND status = 'WAITING_VERIFY'",
            [$data['reason'], $now->copy()->addHours((int) Booking::setting('hold_hours')), Auth::id(), $now, $now, $id]
        );

        return back()->with($ok ? 'ok' : 'err', $ok ? 'Receipt rejected. The buyer has been asked to upload again.' : 'This order is not waiting for verification.');
    }

    // Batal = kursi & ID Number dilepas permanen. Untuk order PAID, refund diurus di luar sistem.
    public function cancel(int $id)
    {
        $now = now();
        $ok = DB::transaction(function () use ($id, $now) {
            $ok = DB::update(
                "UPDATE orders SET status = 'CANCELLED', verified_by = ?, verified_at = ?, updated_at = ?
                 WHERE id = ? AND status IN ('PENDING','WAITING_VERIFY','PAID')",
                [Auth::id(), $now, $now, $id]
            );
            if ($ok) {
                DB::update("UPDATE tickets SET status = 'RELEASED', seat_lock = NULL, id_lock = NULL, updated_at = ? WHERE order_id = ?", [$now, $id]);
            }

            return $ok;
        });

        return back()->with($ok ? 'ok' : 'err', $ok ? 'Order cancelled. The seats and students have been released.' : 'This order is no longer active.');
    }

    // ---------------------------------------------------------------- denah: tutup / buka kursi

    public function seats(Request $request)
    {
        Booking::sweepExpired();

        $studios = DB::select('SELECT id, name FROM studios ORDER BY id');
        $studioId = (int) $request->query('studio', $studios[0]->id ?? 0);
        abort_unless(collect($studios)->contains('id', $studioId), 404);

        $seats = DB::select(
            "SELECT se.id, se.row_label, se.seat_number, se.col_pos, se.is_active, t.status AS ticket, o.booking_code
             FROM seats se
             LEFT JOIN tickets t ON t.seat_id = se.id AND t.seat_lock IS NOT NULL
             LEFT JOIN orders o ON o.id = t.order_id
             WHERE se.studio_id = ? ORDER BY se.row_label, se.col_pos",
            [$studioId]
        );

        $rows = [];
        $cols = 0;
        foreach ($seats as $s) {
            $rows[$s->row_label][$s->col_pos] = $s;
            $cols = max($cols, $s->col_pos);
        }

        return view('admin.seats', compact('studios', 'studioId', 'rows', 'cols'));
    }

    public function saveSeats(Request $request)
    {
        $data = $request->validate([
            'studio_id' => 'required|integer|exists:studios,id',
            'blocked' => 'array',
            'blocked.*' => 'integer',
        ]);
        $blocked = array_map('intval', $data['blocked'] ?? []);

        // Kursi yang sedang dipegang order tidak diubah; batalkan ordernya dulu kalau mau menutupnya.
        $held = DB::table('tickets')->whereNotNull('seat_lock')->pluck('seat_lock')->all();

        DB::table('seats')->where('studio_id', $data['studio_id'])->whereNotIn('id', $held)
            ->update(['is_active' => DB::raw($blocked ? 'id NOT IN ('.implode(',', $blocked).')' : '1')]);

        return back()->with('ok', 'Seat map saved.');
    }

    // ---------------------------------------------------------------- pengaturan

    public function settings()
    {
        $s = DB::table('settings')->pluck('value', 'key');

        return view('admin.settings', ['s' => $s]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'price_student' => 'required|integer|min:0|max:10000000',
            'price_parents' => 'required|integer|min:0|max:10000000',
            'hold_hours' => 'required|integer|min:1|max:72',
            'max_parents_qty' => 'required|integer|min:1|max:50',
            'bank_info' => 'nullable|string|max:500',
            'passkey' => 'nullable|string|min:4|max:100',
            'scanner_pin' => 'nullable|string|min:4|max:20',
        ], [], [
            'price_student' => 'Student price', 'price_parents' => 'Parents price', 'hold_hours' => 'hold time',
            'max_parents_qty' => 'max Parents seats', 'bank_info' => 'bank info', 'passkey' => 'new passkey', 'scanner_pin' => 'scanner PIN',
        ]);

        $now = now();
        $values = collect($data)->except(['passkey', 'scanner_pin'])->map(fn ($v) => (string) $v)->all();
        if (filled($data['passkey'] ?? null)) {
            $values['passkey_hash'] = Hash::make(trim($data['passkey']));
        }
        if (filled($data['scanner_pin'] ?? null)) {
            $values['scanner_pin_hash'] = Hash::make(trim($data['scanner_pin']));
        }
        foreach ($values as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => $now]);
        }

        return back()->with('ok', 'Settings saved.'.(isset($values['passkey_hash']) ? ' New passkey is active.' : '').(isset($values['scanner_pin_hash']) ? ' New scanner PIN is active.' : ''));
    }
}
