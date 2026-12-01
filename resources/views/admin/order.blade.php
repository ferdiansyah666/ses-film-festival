@extends('admin.layout')
@section('title', $order->booking_code)
@section('content')
@php
  use App\Support\Booking;
  use Illuminate\Support\Carbon;
  $isPdf = $order->proof_path && str_ends_with(strtolower($order->proof_path), '.pdf');
  $active = in_array($order->status, ['PENDING', 'WAITING_VERIFY', 'PAID'], true);
@endphp
<a class="back" href="{{ route('admin.orders') }}">@include('admin.icon', ['n' => 'back'])All orders</a>
<div class="titlerow"><h2>{{ $order->booking_code }}</h2><span class="badge b-{{ strtolower($order->status) }}">{{ $statuses[$order->status] ?? $order->status }}</span></div>

<div class="side">
  <div>
    <div class="card">
      <h2>Transfer receipt</h2>
      @if ($order->proof_path)
        @if ($isPdf)
          <p><a class="btn line" href="{{ route('admin.orders.proof', $order->id) }}" target="_blank" rel="noopener">Open receipt PDF</a></p>
        @else
          <a href="{{ route('admin.orders.proof', $order->id) }}" target="_blank" rel="noopener"><img class="proof" src="{{ route('admin.orders.proof', $order->id) }}" alt="Transfer receipt"></a>
        @endif
        <p class="muted small" style="margin-top:8px">Uploaded {{ Carbon::parse($order->proof_uploaded_at)->format('d M Y H:i') }}. Click the image for full size.</p>
      @else
        <p class="muted">No transfer receipt yet.</p>
      @endif
    </div>

    <div class="card">
      <h2>Order details</h2>
      <dl class="kv">
        <dt>Tickets</dt><dd>{{ Booking::ticketSummary($order) }}</dd>
        <dt>Buyer</dt><dd>{{ $order->buyer_name }}</dd>
        <dt>Email</dt><dd>{{ $order->buyer_email }}</dd>
        <dt>WhatsApp</dt><dd><a href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $order->buyer_phone) }}" target="_blank" rel="noopener">{{ $order->buyer_phone }}</a></dd>
        @unless ($order->student_qty)
          <dt>Child</dt><dd>{{ $order->student_name }} &middot; {{ $order->class_name ?: '-' }}<div class="muted small">ID Number {{ $order->id_number ?: '-' }}</div></dd>
        @endunless
        <dt>Studio</dt><dd>{{ $order->studio }}</dd>
        <dt>Created</dt><dd>{{ Carbon::parse($order->created_at)->format('d M Y H:i') }}</dd>
        @if ($order->status === 'PENDING')<dt>Pay by</dt><dd>{{ Carbon::parse($order->expires_at)->format('d M Y H:i') }}</dd>@endif
        @if ($order->verified_at)<dt>Processed</dt><dd>{{ Carbon::parse($order->verified_at)->format('d M Y H:i') }} by {{ $order->verifier }}</dd>@endif
        @if ($order->reject_reason)<dt>Rejection reason</dt><dd>{{ $order->reject_reason }}</dd>@endif
      </dl>
    </div>

    <div class="card tablewrap">
      <table>
        <thead><tr><th>Seat</th><th>Ticket</th><th>Ticket status</th><th>Check-in</th><th>Snack</th></tr></thead>
        <tbody>
          @foreach ($tickets as $t)
            <tr>
              <td><b>{{ $t->seat }}</b></td>
              <td>@if ($t->ticket_type === 'STUDENT')Student &middot; {{ $t->holder_name }}<div class="muted small">ID Number {{ $t->id_number }}{{ $t->year ? ' · Year '.$t->year : '' }}</div>@else Parents @endif</td>
              <td><span class="badge b-{{ strtolower($t->status) }}">{{ ['HELD' => 'Held', 'VALID' => 'Valid', 'USED' => 'Checked in', 'RELEASED' => 'Released'][$t->status] }}</span></td>
              <td class="muted">{{ $t->checked_in_at ? Carbon::parse($t->checked_in_at)->format('H:i') : '-' }}</td>
              <td class="muted">{{ $t->snack_at ? Carbon::parse($t->snack_at)->format('H:i') : '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <div class="card">
      <small class="muted">Amount to receive</small>
      <div class="amount">{{ Booking::rupiah($order->total_amount) }}</div>
      <p class="muted small">{{ Booking::priceBreakdown($tickets) }} + unique code {{ $order->unique_code }}. Match it against the bank statement.</p>
    </div>

    @if ($order->status === 'WAITING_VERIFY')
      <div class="card actions">
        <form method="POST" action="{{ route('admin.orders.approve', $order->id) }}" onsubmit="return confirm('Approve payment {{ $order->booking_code }}?')">
          @csrf<button class="btn ok block" type="submit">@include('admin.icon', ['n' => 'check'])Approve payment</button>
        </form>
        <form method="POST" action="{{ route('admin.orders.reject', $order->id) }}">
          @csrf
          <label>Rejection reason
            <small>Shown to the buyer. Seats stay held and the buyer can upload a new receipt.</small>
            <textarea name="reason" rows="2" maxlength="200" required placeholder="Example: amount does not match">{{ old('reason') }}</textarea>
          </label>
          @error('reason')<p class="err" style="margin:-8px 0 10px">{{ $message }}</p>@enderror
          <button class="btn bad block" type="submit">@include('admin.icon', ['n' => 'x'])Reject receipt</button>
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
*Tickets:* ".Booking::ticketSummary($order)."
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
        <a class="btn ok block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $order->buyer_phone) }}?text={{ rawurlencode($text) }}">Notify via WhatsApp</a>
        <p class="muted small" style="margin-top:8px">Opens WhatsApp with the message pre-filled, just press send.</p>
      </div>
    @endif

    @if ($active)
      <div class="card">
        <form method="POST" action="{{ route('admin.orders.cancel', $order->id) }}" onsubmit="return confirm('Cancel order {{ $order->booking_code }}? The seats and students will be released and this cannot be undone.')">
          @csrf<button class="btn bad block" type="submit">@include('admin.icon', ['n' => 'x'])Cancel order</button>
        </form>
        <p class="muted small" style="margin-top:8px">Seats and students are released permanently.{{ $order->status === 'PAID' ? ' Refunds are handled outside the system.' : '' }}</p>
      </div>
    @endif

    <div class="card">
      <a class="btn line block" href="{{ route('orders.show', $order->access_token) }}" target="_blank" rel="noopener">View buyer page</a>
    </div>
  </div>
</div>
@endsection
