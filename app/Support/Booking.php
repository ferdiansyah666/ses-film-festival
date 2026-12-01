<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;

class Booking
{
    public static function setting(string $key): string
    {
        return (string) DB::table('settings')->where('key', $key)->value('value');
    }

    public static function price(string $type): int
    {
        return (int) self::setting($type === 'STUDENT' ? 'price_student' : 'price_parents');
    }

    /**
     * Order PENDING yang lewat batas waktu: tiket dilepas (kursi bebas), ID Number dilepas.
     * Dipanggil sebelum baca/tulis kursi, jadi tidak butuh cron.
     * Waktu dikirim dari PHP (bukan NOW() MySQL) supaya zona waktunya pasti sama.
     */
    public static function sweepExpired(): void
    {
        $now = now()->toDateTimeString();

        DB::transaction(function () use ($now) {
            DB::update(
                "UPDATE tickets t JOIN orders o ON o.id = t.order_id
                 SET t.status = 'RELEASED', t.seat_lock = NULL, t.id_lock = NULL, t.updated_at = ?
                 WHERE o.status = 'PENDING' AND o.expires_at <= ? AND t.status = 'HELD'",
                [$now, $now]
            );
            DB::update(
                "UPDATE orders SET status = 'EXPIRED', updated_at = ?
                 WHERE status = 'PENDING' AND expires_at <= ?",
                [$now, $now]
            );
        });
    }

    // "2 Student, 5 Parents" dari kolom ringkasan order
    public static function ticketSummary(object $order): string
    {
        return implode(', ', array_filter([
            $order->student_qty ? $order->student_qty.' Student' : null,
            $order->parents_qty ? $order->parents_qty.' Parents' : null,
        ]));
    }

    // "2 × Rp100.000 Student + 5 × Rp200.000 Parents" dari harga yang tersimpan di tiap tiket
    public static function priceBreakdown(array $tickets): string
    {
        return collect($tickets)->groupBy('ticket_type')->sortKeysDesc() // STUDENT dulu
            ->map(fn ($g, $type) => count($g).' × '.self::rupiah((int) $g[0]->price).' '.($type === 'STUDENT' ? 'Student' : 'Parents'))
            ->implode(' + ');
    }

    public static function rupiah(int $n): string
    {
        return 'Rp'.number_format($n, 0, ',', '.');
    }

    public static function qrSvg(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($text);

        return preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    }
}
