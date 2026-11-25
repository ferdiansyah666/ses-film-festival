@extends('admin.layout')
@section('title', $order->booking_code)
@section('content')
@php
  use App\Support\Booking;
  use Illuminate\Support\Carbon;
  $isPdf = $order->proof_path && str_ends_with(strtolower($order->proof_path), '.pdf');
  $active = in_array($order->status, ['PENDING', 'WAITING_VERIFY', 'PAID'], true);
@endphp
<a class="back" href="{{ route('admin.orders') }}">@include('admin.icon', ['n' => 'back'])Semua order</a>
<div class="titlerow"><h2>{{ $order->booking_code }}</h2><span class="badge b-{{ strtolower($order->status) }}">{{ $statuses[$order->status] ?? $order->status }}</span></div>

<div class="side">
  <div>
    <div class="card">
      <h2>Bukti transfer</h2>
      @if ($order->proof_path)
        @if ($isPdf)
          <p><a class="btn line" href="{{ route('admin.orders.proof', $order->id) }}" target="_blank" rel="noopener">Buka PDF bukti transfer</a></p>
        @else
          <a href="{{ route('admin.orders.proof', $order->id) }}" target="_blank" rel="noopener"><img class="proof" src="{{ route('admin.orders.proof', $order->id) }}" alt="Bukti transfer"></a>
        @endif
        <p class="muted small" style="margin-top:8px">Diupload {{ Carbon::parse($order->proof_uploaded_at)->format('d M Y H:i') }}. Klik gambar untuk ukuran penuh.</p>
      @else
        <p class="muted">Belum ada bukti transfer.</p>
      @endif
    </div>

    <div class="card">
      <h2>Data order</h2>
      <dl class="kv">
        <dt>Jenis</dt><dd>{{ $order->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &times; {{ $order->qty }}</dd>
        <dt>Pembeli</dt><dd>{{ $order->buyer_name }}</dd>
        <dt>Email</dt><dd>{{ $order->buyer_email }}</dd>
        <dt>WhatsApp</dt><dd><a href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $order->buyer_phone) }}" target="_blank" rel="noopener">{{ $order->buyer_phone }}</a></dd>
        @if ($order->ticket_type === 'STUDENT')
          <dt>ID Number</dt><dd>{{ $order->id_number }}</dd>
        @else
          <dt>Nama anak</dt><dd>{{ $order->student_name }}</dd>
        @endif
        <dt>Kelas</dt><dd>{{ $order->class_name ?: '-' }}</dd>
        <dt>Studio</dt><dd>{{ $order->studio }}</dd>
        <dt>Dibuat</dt><dd>{{ Carbon::parse($order->created_at)->format('d M Y H:i') }}</dd>
        @if ($order->status === 'PENDING')<dt>Batas bayar</dt><dd>{{ Carbon::parse($order->expires_at)->format('d M Y H:i') }}</dd>@endif
        @if ($order->verified_at)<dt>Diproses</dt><dd>{{ Carbon::parse($order->verified_at)->format('d M Y H:i') }} oleh {{ $order->verifier }}</dd>@endif
        @if ($order->reject_reason)<dt>Alasan tolak</dt><dd>{{ $order->reject_reason }}</dd>@endif
      </dl>
    </div>

    <div class="card tablewrap">
      <table>
        <thead><tr><th>Kursi</th><th>Status tiket</th><th>Check-in</th></tr></thead>
        <tbody>
          @foreach ($tickets as $t)
            <tr>
              <td><b>{{ $t->seat }}</b></td>
              <td><span class="badge b-{{ strtolower($t->status) }}">{{ ['HELD' => 'Ditahan', 'VALID' => 'Aktif', 'USED' => 'Sudah masuk', 'RELEASED' => 'Dilepas'][$t->status] }}</span></td>
              <td class="muted">{{ $t->checked_in_at ? Carbon::parse($t->checked_in_at)->format('H:i') : '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <div class="card">
      <small class="muted">Nominal yang harus masuk</small>
      <div class="amount">{{ Booking::rupiah($order->total_amount) }}</div>
      <p class="muted small">{{ $order->qty }} &times; {{ Booking::rupiah($order->unit_price) }} + kode unik {{ $order->unique_code }}. Cocokkan dengan mutasi rekening.</p>
    </div>

    @if ($order->status === 'WAITING_VERIFY')
      <div class="card actions">
        <form method="POST" action="{{ route('admin.orders.approve', $order->id) }}" onsubmit="return confirm('Setujui pembayaran {{ $order->booking_code }}?')">
          @csrf<button class="btn ok block" type="submit">@include('admin.icon', ['n' => 'check'])Setujui pembayaran</button>
        </form>
        <form method="POST" action="{{ route('admin.orders.reject', $order->id) }}">
          @csrf
          <label>Alasan tolak
            <small>Ditampilkan ke pembeli. Kursi tetap ditahan dan pembeli bisa upload ulang.</small>
            <textarea name="reason" rows="2" maxlength="200" required placeholder="Contoh: nominal tidak sesuai">{{ old('reason') }}</textarea>
          </label>
          @error('reason')<p class="err" style="margin:-8px 0 10px">{{ $message }}</p>@enderror
          <button class="btn bad block" type="submit">@include('admin.icon', ['n' => 'x'])Tolak bukti</button>
        </form>
      </div>
    @endif

    @if ($order->status === 'PAID' || ($order->status === 'PENDING' && $order->reject_reason))
      @php
        $link = route('orders.show', $order->access_token);
        $seatList = collect($tickets)->pluck('seat')->implode(', ');
        $head = "Hello {$order->buyer_name},

";
        $foot = "

Thank you,
SES Short Film Festival Committee";
        $text = $order->status === 'PAID'
          ? $head."Your payment has been confirmed and your tickets are ready.

"
            ."*Booking code:* {$order->booking_code}
*Studio:* {$order->studio}
*Seat(s):* {$seatList}
*Date:* ".config('festival.date').', '.config('festival.venue')."

"
            ."Open your tickets and download the invoice and e-ticket (PDF) here:
{$link}

"
            .'Please show the QR code at the entrance.'.$foot
          : $head."We could not verify the transfer receipt for booking *{$order->booking_code}*.

"
            ."*Reason:* {$order->reject_reason}

"
            ."Your seats are still held. Please upload a valid receipt here before the deadline:
{$link}".$foot;
      @endphp
      <div class="card">
        <a class="btn ok block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $order->buyer_phone) }}?text={{ rawurlencode($text) }}">Kabari via WhatsApp</a>
        <p class="muted small" style="margin-top:8px">Membuka WhatsApp dengan pesan yang sudah terisi, tinggal kirim.</p>
      </div>
    @endif

    @if ($active)
      <div class="card">
        <form method="POST" action="{{ route('admin.orders.cancel', $order->id) }}" onsubmit="return confirm('Batalkan order {{ $order->booking_code }}? Kursi dan ID Number akan dilepas dan tidak bisa dikembalikan.')">
          @csrf<button class="btn bad block" type="submit">@include('admin.icon', ['n' => 'x'])Batalkan order</button>
        </form>
        <p class="muted small" style="margin-top:8px">Kursi dan ID Number dilepas permanen.{{ $order->status === 'PAID' ? ' Refund diurus di luar sistem.' : '' }}</p>
      </div>
    @endif

    <div class="card">
      <a class="btn line block" href="{{ route('orders.show', $order->access_token) }}" target="_blank" rel="noopener">Lihat halaman pembeli</a>
    </div>
  </div>
</div>
@endsection
