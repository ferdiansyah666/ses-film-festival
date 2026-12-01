<?php

namespace App\Http\Controllers;

use App\Support\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

// Scanner check-in hari H: tanpa akun, cukup PIN bersama. Boleh keluar-masuk:
// scan pertama = masuk (USED), scan ulang = peringatan saja, bukan penolakan.
class CheckinController extends Controller
{
    private const ACCESS = 'scanner_access';

    public function index(Request $request)
    {
        if (! $request->session()->get(self::ACCESS)) {
            return view('checkin.pin', ['enabled' => Booking::setting('scanner_pin_hash') !== '']);
        }

        return view('checkin.scan', ['stats' => $this->stats()]);
    }

    // Check-in di dalam panel admin: sudah login admin, jadi tanpa PIN.
    public function panel()
    {
        return view('admin.checkin', ['stats' => $this->stats()]);
    }

    public function unlock(Request $request)
    {
        $request->validate(['pin' => 'required|string|max:30']);
        $hash = Booking::setting('scanner_pin_hash');
        $key = 'scanner-pin:'.$request->ip();

        if ($hash === '') {
            throw ValidationException::withMessages(['pin' => 'The scanner is not active yet. An admin needs to set the PIN under Settings.']);
        }
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['pin' => 'Too many attempts. Try again in a few minutes.']);
        }
        if (! Hash::check(trim($request->input('pin')), $hash)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['pin' => 'Incorrect PIN.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(self::ACCESS, true);

        return redirect()->route('checkin');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(self::ACCESS);

        return redirect()->route('checkin');
    }

    public function scan(Request $request)
    {
        abort_unless($request->session()->get(self::ACCESS) || Auth::check(), 403); // PIN petugas ATAU admin login
        $data = $request->validate(['token' => 'required|string|max:64', 'studio_id' => 'nullable|integer']);
        $token = trim($data['token']);
        $door = (int) ($data['studio_id'] ?? 0); // 0 = tidak dibatasi studio

        $t = $this->ticket($token);
        if (! $t) {
            return $this->reply('INVALID', 'Unknown QR code. This is not a ticket for this festival.');
        }
        if ($t->status === 'HELD') {
            return $this->reply('NOT_PAID', 'This ticket is not paid yet.', $t);
        }
        if ($t->status === 'RELEASED') {
            return $this->reply('NOT_PAID', 'This ticket was cancelled or has expired.', $t);
        }
        if ($door && $door !== (int) $t->studio_id) {
            return $this->reply('WRONG_STUDIO', "This ticket is for {$t->studio}, not this studio.", $t);
        }

        // Atomik: dua scanner yang memindai QR yang sama bersamaan, hanya satu yang berhasil masuk.
        $now = now();
        $first = DB::update(
            "UPDATE tickets SET status = 'USED', checked_in_at = ?, updated_at = ? WHERE id = ? AND status = 'VALID'",
            [$now, $now, $t->id]
        );
        if ($first) {
            return $this->reply('OK', 'Welcome, please enter.', $t, $now);
        }

        $t = $this->ticket($token);

        return $this->reply('AGAIN', 'This ticket has already been used to enter.', $t, $t->checked_in_at);
    }

    private function ticket(string $token)
    {
        return DB::selectOne(
            "SELECT t.id, t.status, t.checked_in_at, t.holder_name, CONCAT(se.row_label, se.seat_number) AS seat,
                    s.id AS studio_id, s.name AS studio, o.booking_code, t.ticket_type
             FROM tickets t
             JOIN seats se ON se.id = t.seat_id JOIN studios s ON s.id = se.studio_id JOIN orders o ON o.id = t.order_id
             WHERE t.qr_token = ?",
            [$token]
        );
    }

    private function reply(string $result, string $message, $t = null, $at = null)
    {
        return response()->json([
            'result' => $result,
            'message' => $message,
            'ticket' => $t ? [
                'seat' => $t->seat, 'studio' => $t->studio, 'holder' => $t->holder_name, 'code' => $t->booking_code,
                'type' => $t->ticket_type === 'STUDENT' ? 'Student' : 'Parents',
                'at' => $at ? \Illuminate\Support\Carbon::parse($at)->format('H:i') : null,
            ] : null,
            'stats' => $this->stats(),
        ]);
    }

    public function stats(): array
    {
        return array_map(fn ($s) => (object) ['id' => (int) $s->id, 'name' => $s->name, 'sold' => (int) $s->sold, 'used' => (int) $s->used], DB::select(
            "SELECT s.id, s.name, COALESCE(SUM(t.status IN ('VALID','USED')), 0) AS sold, COALESCE(SUM(t.status = 'USED'), 0) AS used
             FROM studios s
             LEFT JOIN seats se ON se.studio_id = s.id
             LEFT JOIN tickets t ON t.seat_id = se.id AND t.seat_lock IS NOT NULL
             GROUP BY s.id, s.name ORDER BY s.id"
        ));
    }
}
