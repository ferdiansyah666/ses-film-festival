@php use App\Support\Booking; @endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $order->booking_code }}</title>
<style>
  body{font-family:DejaVu Sans,sans-serif;color:#1b1b2f;font-size:12px}
  h2{font-size:14px;margin:22px 0 8px;color:#533281}
  .muted{color:#666} table{width:100%;border-collapse:collapse} td,th{padding:6px 8px;border-bottom:1px solid #ddd;text-align:left;vertical-align:top}
  th{width:30%;color:#555;font-weight:normal} .tot th,.tot td{font-weight:bold;color:#1b1b2f;border-top:2px solid #533281;border-bottom:0}
  .ticket{border:1.5px dashed #533281;border-radius:8px;padding:12px;margin-bottom:14px;page-break-inside:avoid}
  .ticket td{border:0;padding:2px 8px} .seat{font-size:22px;font-weight:bold}
</style></head><body>
<table style="background:#533281;border-radius:8px"><tr>
  <td style="border:0;width:90px;padding:12px"><img width="80" src="data:image/png;base64,{{ $logo }}"></td>
  <td style="border:0;color:#fff;vertical-align:middle"><div style="font-size:20px;font-weight:bold">SES Short Film Festival</div>
    <div style="color:#E3D9F5">{{ config('festival.date') }} &middot; {{ config('festival.venue') }}</div></td>
</tr></table>

<h2>Invoice {{ $order->booking_code }}</h2>
<table>
  <tr><th>Name</th><td>{{ $order->buyer_name }}</td></tr>
  <tr><th>Email / WhatsApp</th><td>{{ $order->buyer_email }} / {{ $order->buyer_phone }}</td></tr>
  <tr><th>Tickets</th><td>{{ Booking::priceBreakdown($tickets) }}</td></tr>
  <tr><th>Studio</th><td>{{ $order->studio_name }}, starts {{ $order->studio_time }}</td></tr>
  <tr class="tot"><th>Total paid</th><td>{{ Booking::rupiah($order->total_amount) }} (includes unique code {{ $order->unique_code }})</td></tr>
</table>
<div class="muted" style="margin-top:6px">Status: PAID by bank transfer.</div>

<h2>E-Ticket</h2>
@foreach ($tickets as $t)
  <div class="ticket"><table><tr>
    <td style="width:170px"><img width="150" height="150" src="data:image/svg+xml;base64,{{ base64_encode(Booking::qrSvg($t->qr_token)) }}"></td>
    <td><div class="seat">Seat {{ $t->seat }}</div>{{ $order->studio_name }}<br>{{ $order->studio_time }}<br><b>{{ $t->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &middot; {{ $t->holder_name }}</b>
      <div class="muted" style="margin-top:8px">Show this QR code at the door.</div>
      <div style="margin-top:6px;padding:6px 8px;background:#F3EEFB;border-radius:6px">QR code not scanning? Tell the staff this manual code:
        <b style="font-size:14px;letter-spacing:1px">{{ $order->booking_code }}</b> (seat {{ $t->seat }})</div></td>
  </tr></table></div>
@endforeach
</body></html>
