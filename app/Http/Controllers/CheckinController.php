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

    // Dua pos: entry (pintu studio) dan snack. Scan hanya menampilkan tiket; baru tercatat saat petugas
    // menekan tombol (confirm = true). Entry boleh berulang (keluar-masuk), snack hanya sekali per tiket.
    public function scan(Request $request)
    {
        abort_unless($request->session()->get(self::ACCESS) || Auth::check(), 403); // PIN petugas ATAU admin login
        $data = $request->validate([
            'token' => 'required|string|max:64',
            'studio_id' => 'nullable|integer',
            'mode' => 'nullable|in:entry,snack',
            'confirm' => 'nullable|boolean',
        ]);
        $token = trim($data['token']);
        $snack = ($data['mode'] ?? 'entry') === 'snack';
        $door = $snack ? 0 : (int) ($data['studio_id'] ?? 0); // 0 = tidak dibatasi studio; pos snack tidak terikat pintu

        // QR rusak / tidak terbaca: petugas ketik kode booking (tercetak di PDF), lalu pilih kursi dari daftar.
        if (preg_match('/^SFF[A-Z0-9]{6}$/i', $token)) {
            $rows = $this->tickets('o.booking_code', strtoupper($token));
            if (! $rows) {
                return $this->reply('INVALID', 'Booking code not found. Please check the code.');
            }

            return response()->json([
                'result' => 'ORDER',
                'message' => 'Choose the seat to process.',
                'code' => strtoupper($token),
                'tickets' => array_map(fn ($t) => $this->card($t) + array_combine(['result', 'message'], $this->verdict($t, $snack, $door)) + ['token' => $t->qr_token], $rows),
                'stats' => $this->stats(),
            ]);
        }

        $t = $this->tickets('t.qr_token', $token)[0] ?? null;
        if (! $t) {
            return $this->reply('INVALID', 'Unknown QR code. This is not a ticket for this festival.');
        }
        [$result, $message] = $this->verdict($t, $snack, $door);
        if (empty($data['confirm']) || ! in_array($result, ['READY', 'AGAIN'], true)) {
            return $this->reply($result, $message, $t);
        }

        // Atomik: dua petugas menekan tombol bersamaan untuk tiket yang sama, hanya tercatat sekali.
        $now = now();
        if ($snack) {
            $given = DB::update(
                "UPDATE tickets SET snack_at = ?, updated_at = ? WHERE id = ? AND snack_at IS NULL AND status IN ('VALID','USED')",
                [$now, $now, $t->id]
            );

            return $given
                ? $this->reply('OK', 'Snack given.', $this->tickets('t.id', $t->id)[0])
                : $this->reply('SNACK_TAKEN', 'The snack for this ticket has already been taken.', $this->tickets('t.id', $t->id)[0]);
        }

        DB::update( // masuk ulang tidak mengubah jam masuk pertama
            "UPDATE tickets SET status = 'USED', checked_in_at = ?, updated_at = ? WHERE id = ? AND status = 'VALID'",
            [$now, $now, $t->id]
        );

        return $this->reply('OK', $t->status === 'USED' ? 'Welcome back, please enter.' : 'Welcome, please enter.', $this->tickets('t.id', $t->id)[0]);
    }

    // Hasil sebelum tombol ditekan. READY/AGAIN = boleh diproses, sisanya ditolak.
    private function verdict(object $t, bool $snack, int $door): array
    {
        return match (true) {
            $t->status === 'HELD' => ['NOT_PAID', 'This ticket is not paid yet.'],
            $t->status === 'RELEASED' => ['NOT_PAID', 'This ticket was cancelled or has expired.'],
            $door && $door !== (int) $t->studio_id => ['WRONG_STUDIO', "This ticket is for {$t->studio}, not this studio."],
            $snack && (bool) $t->snack_at => ['SNACK_TAKEN', 'The snack for this ticket has already been taken.'],
            $snack => ['READY', 'Snack available. Press Give snack.'],
            $t->status === 'USED' => ['AGAIN', 'Already checked in. Re-entry is allowed, press Check in.'],
            default => ['READY', 'Valid ticket. Press Check in.'],
        };
    }

    // $col hanya dari kode ini (t.qr_token / t.id / o.booking_code), nilainya di-bind.
    private function tickets(string $col, $value): array
    {
        return DB::select(
            "SELECT t.id, t.qr_token, t.status, t.checked_in_at, t.snack_at, t.holder_name, CONCAT(se.row_label, se.seat_number) AS seat,
                    s.id AS studio_id, s.name AS studio, o.booking_code, t.ticket_type
             FROM tickets t
             JOIN seats se ON se.id = t.seat_id JOIN studios s ON s.id = se.studio_id JOIN orders o ON o.id = t.order_id
             WHERE $col = ? ORDER BY t.ticket_type, se.row_label, se.col_pos",
            [$value]
        );
    }

    private function card(object $t): array
    {
        return [
            'seat' => $t->seat, 'studio' => $t->studio, 'holder' => $t->holder_name, 'code' => $t->booking_code,
            'type' => $t->ticket_type === 'STUDENT' ? 'Student' : 'Parents',
            'entered' => $t->checked_in_at ? \Illuminate\Support\Carbon::parse($t->checked_in_at)->format('H:i') : null,
            'snack' => $t->snack_at ? \Illuminate\Support\Carbon::parse($t->snack_at)->format('H:i') : null,
        ];
    }

    private function reply(string $result, string $message, $t = null)
    {
        return response()->json([
            'result' => $result,
            'message' => $message,
            'ticket' => $t ? $this->card($t) : null,
            'stats' => $this->stats(),
        ]);
    }

    public function stats(): array
    {
        return array_map(fn ($s) => (object) ['id' => (int) $s->id, 'name' => $s->name, 'sold' => (int) $s->sold, 'used' => (int) $s->used, 'snack' => (int) $s->snack], DB::select(
            "SELECT s.id, s.name, COALESCE(SUM(t.status IN ('VALID','USED')), 0) AS sold, COALESCE(SUM(t.status = 'USED'), 0) AS used,
                    COALESCE(SUM(t.status IN ('VALID','USED') AND t.snack_at IS NOT NULL), 0) AS snack
             FROM studios s
             LEFT JOIN seats se ON se.studio_id = s.id
             LEFT JOIN tickets t ON t.seat_id = se.id AND t.seat_lock IS NOT NULL
             GROUP BY s.id, s.name ORDER BY s.id"
        ));
    }
}
