<?php

namespace App\Http\Controllers;

use App\Support\Booking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    private const ACCESS = 'ticket_access';

    private const MAX_STUDENTS = 5;

    // ---------------------------------------------------------------- gerbang passkey

    public function gate(Request $request)
    {
        if ($request->session()->get(self::ACCESS)) {
            return redirect()->route('tickets.book', $request->only('type'));
        }

        return view('tickets.passkey', ['type' => $request->query('type')]);
    }

    public function unlock(Request $request)
    {
        $request->validate(['passkey' => 'required|string|max:100']);
        $key = 'passkey:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $min = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages(['passkey' => "Too many wrong attempts. Please try again in $min minute(s)."]);
        }

        if (! Hash::check(trim($request->input('passkey')), Booking::setting('passkey_hash'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['passkey' => 'Incorrect passkey.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(self::ACCESS, true);

        return redirect()->route('tickets.book', $request->only('type'));
    }

    // ---------------------------------------------------------------- pilih tiket & kursi

    public function create(Request $request)
    {
        if (! $request->session()->get(self::ACCESS)) {
            return redirect()->route('tickets');
        }

        Booking::sweepExpired();

        // kursi terpegang: HELD = menunggu bayar/verifikasi (Pending payment), VALID/USED = Sold
        $taken = DB::table('tickets')->whereNotNull('seat_lock')->pluck('status', 'seat_lock');
        $seats = DB::select('SELECT id, studio_id, row_label, seat_number, col_pos, is_active FROM seats ORDER BY studio_id, row_label, col_pos');
        $studios = DB::select('SELECT id, name, starts_at FROM studios ORDER BY id');

        foreach ($studios as $s) {
            $s->rows = [];
            $s->free = 0;
            $s->cols = 0;
        }
        $byId = collect($studios)->keyBy('id');
        foreach ($seats as $seat) {
            $seat->available = $seat->is_active && ! isset($taken[$seat->id]);
            $seat->pending = ($taken[$seat->id] ?? null) === 'HELD';
            $st = $byId[$seat->studio_id];
            $st->rows[$seat->row_label][$seat->col_pos] = $seat;
            $st->cols = max($st->cols, $seat->col_pos);
            $st->free += $seat->available ? 1 : 0;
        }

        return view('tickets.book', [
            'studios' => $studios,
            'type' => $request->query('type') === 'parents' ? 'parents' : 'student', // jumlah awal dari kartu tiket yang diklik
            'priceStudent' => Booking::price('STUDENT'),
            'priceParents' => Booking::price('PARENTS'),
            'maxStudents' => self::MAX_STUDENTS,
            'maxParents' => (int) Booking::setting('max_parents_qty'),
            'holdHours' => (int) Booking::setting('hold_hours'),
            // ~100 siswa: ditanam di halaman (sudah di balik passkey) untuk saran nama, tanpa endpoint.
            'roster' => DB::table('students')->orderBy('name')->get(['id_number', 'name', 'year']),
        ]);
    }

    // Satu order boleh campur: N tiket Student (tiap tiket 1 siswa dari daftar, 1 siswa 1 tiket se-festival)
    // + M tiket Parents. Order Parents saja wajib memilih 1 anak.
    public function store(Request $request)
    {
        if (! $request->session()->get(self::ACCESS)) {
            return redirect()->route('tickets');
        }

        $maxParents = (int) Booking::setting('max_parents_qty');
        $sq = max(0, (int) $request->input('student_qty'));
        $pq = max(0, (int) $request->input('parents_qty'));
        $total = $sq + $pq;

        if ($total < 1) {
            throw ValidationException::withMessages(['student_qty' => 'Please add at least one ticket.']);
        }

        $data = $request->validate([
            'student_qty' => 'required|integer|min:0|max:'.self::MAX_STUDENTS,
            'parents_qty' => "required|integer|min:0|max:$maxParents",
            'studio_id' => 'required|integer|exists:studios,id',
            'seats' => ['required', 'array', 'size:'.max(1, $total)],
            'seats.*' => 'required|integer|distinct',
            'buyer_name' => 'required|string|max:100',
            'buyer_email' => 'required|email|max:120',
            'buyer_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{7,18}$/'],
            'students' => $sq ? "required|array|size:$sq" : 'exclude',
            'students.*' => $sq ? 'required|string|max:20|distinct|exists:students,id_number' : 'exclude',
            'child_id_number' => $sq ? 'exclude' : 'required|string|max:20|exists:students,id_number',
        ], [
            'student_qty.max' => 'You can book up to '.self::MAX_STUDENTS.' Student tickets per order.',
            'parents_qty.max' => "You can book up to $maxParents Parents tickets per order.",
            'seats.required' => 'Please choose your seats.',
            'seats.size' => $total ? "Please choose exactly $total seat".($total > 1 ? 's' : '').'.' : 'Please add at least one ticket.',
            'students.*.required' => 'Please choose a name from the list.',
            'students.*.exists' => 'Please choose a name from the list.',
            'students.*.distinct' => 'This student is already chosen in this order.',
            'child_id_number.required' => "Please choose your child's name from the list.",
            'child_id_number.exists' => "Please choose your child's name from the list.",
            'buyer_phone.regex' => 'Please enter a valid WhatsApp number.',
        ], [
            'buyer_name' => 'your name', 'buyer_email' => 'email', 'buyer_phone' => 'WhatsApp number', 'child_id_number' => "child's name",
        ]);

        Booking::sweepExpired();

        // urut posisi di denah: tiket Student dapat kursi pertama
        $seatIds = DB::table('seats')->whereIn('id', array_map('intval', $data['seats']))
            ->where('studio_id', $data['studio_id'])->where('is_active', true)
            ->orderBy('row_label')->orderBy('col_pos')->pluck('id')->all();
        if (count($seatIds) !== $total) {
            throw ValidationException::withMessages(['seats' => 'Some selected seats are not available in this studio. Please choose again.']);
        }

        $ids = array_values($data['students'] ?? []);
        $owned = DB::table('tickets')->whereIn('id_lock', $ids)->pluck('id_lock')->all();
        if ($owned) {
            throw ValidationException::withMessages(collect($ids)->filter(fn ($id) => in_array($id, $owned, true))
                ->mapWithKeys(fn ($id, $i) => ["students.$i" => 'This student already has a Student ticket.'])->all());
        }

        // Nama + kelas siswa diambil dari daftar siswa resmi, bukan dari ketikan.
        $roster = DB::table('students')->whereIn('id_number', $sq ? $ids : [$data['child_id_number']])->get()->keyBy('id_number');
        $child = $roster[$sq ? $ids[0] : $data['child_id_number']];

        $prices = ['STUDENT' => Booking::price('STUDENT'), 'PARENTS' => Booking::price('PARENTS')];
        $now = now();
        $token = Str::random(40);

        // tiket per kursi: $sq pertama Student (siswa sesuai urutan field), sisanya Parents
        $tickets = [];
        foreach ($seatIds as $i => $seatId) {
            $student = $i < $sq ? $roster[$ids[$i]] : null;
            $tickets[] = [
                'seat_id' => $seatId,
                'ticket_type' => $student ? 'STUDENT' : 'PARENTS',
                'price' => $prices[$student ? 'STUDENT' : 'PARENTS'],
                'id_number' => $student?->id_number,
                'id_lock' => $student?->id_number,
                'qr_token' => Str::random(32),
                'holder_name' => $student->name ?? $data['buyer_name'],
                'status' => 'HELD',
                'seat_lock' => $seatId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        try {
            DB::transaction(function () use ($data, $sq, $pq, $total, $tickets, $child, $now, $token) {
                $uniqueCode = random_int(1, 999);
                $orderId = DB::table('orders')->insertGetId([
                    'booking_code' => $this->newBookingCode(),
                    'access_token' => $token,
                    'buyer_name' => $data['buyer_name'],
                    'buyer_phone' => $data['buyer_phone'],
                    'buyer_email' => $data['buyer_email'],
                    'id_number' => $child->id_number,
                    'student_name' => $child->name,
                    'class_name' => 'Year '.$child->year,
                    'studio_id' => $data['studio_id'],
                    'qty' => $total,
                    'student_qty' => $sq,
                    'parents_qty' => $pq,
                    'unique_code' => $uniqueCode,
                    'total_amount' => array_sum(array_column($tickets, 'price')) + $uniqueCode,
                    'status' => 'PENDING',
                    'expires_at' => $now->copy()->addHours((int) Booking::setting('hold_hours')),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('tickets')->insert(array_map(fn ($t) => ['order_id' => $orderId] + $t, $tickets));
            });
        } catch (UniqueConstraintViolationException $e) {
            // Pembeli lain lebih dulu: kunci di DB yang menolak, bukan pengecekan di atas.
            // Cocokkan nama index, bukan nama kolom: pesan MySQL ikut memuat SQL INSERT berisi kedua kolom.
            if (str_contains($e->getMessage(), 'tickets_id_lock_unique')) {
                throw ValidationException::withMessages(['students' => 'One of the students just got a Student ticket in another order. Please check the names.']);
            }
            if (str_contains($e->getMessage(), 'tickets_seat_lock_unique')) {
                throw ValidationException::withMessages(['seats' => 'Sorry, one of your seats was just taken by someone else. Please choose again.']);
            }
            throw $e;
        }

        return redirect()->route('orders.show', $token)->with('created', true);
    }

    private function newBookingCode(): string
    {
        do {
            $code = 'SFF'.substr(str_shuffle(str_repeat('ABCDEFGHJKMNPQRSTUVWXYZ23456789', 3)), 0, 6);
        } while (DB::table('orders')->where('booking_code', $code)->exists());

        return $code;
    }

    // ---------------------------------------------------------------- status order & bukti bayar

    // Order + tiketnya berdasarkan token URL (dipakai halaman status dan PDF)
    private function orderByToken(string $token): array
    {
        Booking::sweepExpired();

        $order = DB::selectOne(
            'SELECT o.*, s.name AS studio_name, s.starts_at AS studio_time FROM orders o JOIN studios s ON s.id = o.studio_id WHERE o.access_token = ?',
            [$token]
        );
        abort_unless($order, 404);

        $tickets = DB::select(
            "SELECT t.qr_token, t.status, t.holder_name, t.ticket_type, t.price, t.id_number, st.year, CONCAT(se.row_label, se.seat_number) AS seat
             FROM tickets t JOIN seats se ON se.id = t.seat_id LEFT JOIN students st ON st.id_number = t.id_number
             WHERE t.order_id = ? ORDER BY t.ticket_type, se.row_label, se.col_pos", // ENUM urut indeks: STUDENT dulu
            [$order->id]
        );

        return [$order, $tickets];
    }

    public function show(string $token)
    {
        [$order, $tickets] = $this->orderByToken($token);

        return view('orders.show', ['order' => $order, 'tickets' => $tickets, 'bank' => Booking::setting('bank_info')]);
    }

    // PDF invoice + e-ticket, hanya untuk order lunas
    public function pdf(string $token)
    {
        [$order, $tickets] = $this->orderByToken($token);
        abort_unless($order->status === 'PAID', 404);

        // dompdf tidak andal membaca WebP: ubah logo ke PNG lewat GD
        ob_start();
        imagepng(imagecreatefromwebp(public_path('img/ses-logo-white.webp')));
        $logo = base64_encode(ob_get_clean());

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml(view('orders.pdf', compact('order', 'tickets', 'logo'))->render());
        $dompdf->setPaper('A4');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="SES-SFF-'.$order->booking_code.'.pdf"',
        ]);
    }

    public function upload(Request $request, string $token)
    {
        $request->validate(['proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120'], [
            'proof.max' => 'The file must not be larger than 5 MB.',
        ], ['proof' => 'payment receipt']);

        Booking::sweepExpired();

        $order = DB::table('orders')->where('access_token', $token)->first(['id', 'status']);
        abort_unless($order, 404);

        $path = $request->file('proof')->store('proofs');
        $now = now();

        // Bersyarat: hanya order PENDING yang belum lewat batas waktu yang boleh berubah.
        $ok = DB::update(
            "UPDATE orders SET status = 'WAITING_VERIFY', proof_path = ?, proof_uploaded_at = ?, reject_reason = NULL, updated_at = ?
             WHERE id = ? AND status = 'PENDING' AND expires_at > ?",
            [$path, $now, $now, $order->id, $now]
        );

        if (! $ok) {
            Storage::delete($path);

            return back()->withErrors(['proof' => 'This order can no longer accept a receipt. It may have expired.']);
        }

        return redirect()->route('orders.show', $token)->with('uploaded', true);
    }

    // ---------------------------------------------------------------- cari order (link hilang)

    public function find()
    {
        return view('orders.find');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate(['buyer_email' => 'required|email', 'buyer_phone' => 'required|string|max:20']);
        $key = 'lookup:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['buyer_email' => 'Too many attempts. Please try again later.']);
        }
        RateLimiter::hit($key, 600);

        // Email dan nomor HP harus sama-sama cocok. Nomor dibandingkan tanpa format: 0812, +62812, 62812 dianggap sama.
        $phone = $this->digits($data['buyer_phone']);
        $orders = collect(DB::select(
            "SELECT o.access_token, o.booking_code, o.status, o.student_qty, o.parents_qty, o.buyer_phone, s.name AS studio,
                    (SELECT GROUP_CONCAT(CONCAT(se.row_label, se.seat_number) ORDER BY se.row_label, se.seat_number SEPARATOR ', ')
                     FROM tickets t JOIN seats se ON se.id = t.seat_id WHERE t.order_id = o.id) AS seats
             FROM orders o JOIN studios s ON s.id = o.studio_id
             WHERE o.buyer_email = ? ORDER BY o.id DESC",
            [trim($data['buyer_email'])]
        ))->filter(fn ($o) => $this->digits($o->buyer_phone) === $phone)->values();

        if ($orders->isEmpty()) {
            throw ValidationException::withMessages(['buyer_email' => 'No order found with that email and phone number.']);
        }
        if ($orders->count() === 1) {
            return redirect()->route('orders.show', $orders[0]->access_token);
        }

        return view('orders.list', ['orders' => $orders]);
    }

    private function digits(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);

        return str_starts_with($d, '0') ? '62'.substr($d, 1) : $d;
    }
}
