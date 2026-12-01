@extends('layouts.site')
@section('title', 'Order '.$order->booking_code.' | SES Short Film Festival')
@section('content')
@php
  use App\Support\Booking;
  $labels = [
    'PENDING' => ['Waiting for payment', 'Transfer the exact amount below, then upload your receipt.'],
    'WAITING_VERIFY' => ['Receipt received', 'We are checking your payment. Your QR ticket will appear here once verified, and we will let you know via WhatsApp.'],
    'PAID' => ['Paid', 'Your tickets are ready. Show the QR code at the studio entrance.'],
    'REJECTED' => ['Payment not accepted', $order->reject_reason ?: 'Please contact the committee.'],
    'EXPIRED' => ['Expired', 'The payment time has passed and your seats have been released. You can make a new booking.'],
    'CANCELLED' => ['Cancelled', 'This order has been cancelled by the committee.'],
  ][$order->status];
  $seatList = collect($tickets)->pluck('seat')->join(', ');
@endphp
@include('partials.pagehead', ['eyebrow' => 'Booking code', 'title' => $order->booking_code, 'sub' => $labels[0], 'flip' => true])

<section class="paper">
  <div class="wrap narrow-wrap">
    @if (session('created'))
      <div class="alert ok">Your seats are held. <strong>Save this page</strong> (bookmark it) or note your booking code <strong>{{ $order->booking_code }}</strong> to come back later.</div>
    @endif
    @if (session('uploaded'))
      <div class="alert ok">Thank you. Your receipt has been uploaded.</div>
    @endif

    <div class="card status st-{{ strtolower($order->status) }}">
      <span class="pill">{{ $labels[0] }}</span>
      <p>{{ $labels[1] }}</p>
    </div>

    <div class="card">
      <h2>Order summary</h2>
      <dl class="kv">
        <dt>Tickets</dt><dd>{{ Booking::ticketSummary($order) }}</dd>
        <dt>Studio</dt><dd>{{ $order->studio_name }} &middot; starts {{ $order->studio_time }}</dd>
        <dt>Seats</dt><dd>{{ $seatList }}</dd>
        <dt>Date</dt><dd>{{ config('festival.date') }}, {{ config('festival.venue') }}</dd>
        <dt>Name</dt><dd>{{ $order->buyer_name }}</dd>
        @if ($order->student_qty)
          <dt>Students</dt><dd>@foreach ($tickets as $t)@if ($t->ticket_type === 'STUDENT'){{ $t->holder_name }} <span class="muted">(Year {{ $t->year }})</span>@if (! $loop->last)<br>@endif @endif @endforeach</dd>
        @else
          <dt>Child</dt><dd>{{ $order->student_name }}@if($order->class_name) ({{ $order->class_name }})@endif</dd>
        @endif
        <dt>Email</dt><dd>{{ $order->buyer_email }}</dd>
      </dl>
    </div>

    @if ($order->status === 'PENDING' && $order->reject_reason)
      <div class="alert">Your previous receipt was not accepted: <strong>{{ $order->reject_reason }}</strong>. Please upload a valid receipt before the new deadline below.</div>
    @endif

    @if ($order->status === 'PENDING')
      <div class="card pay">
        <h2>Pay by bank transfer</h2>
        <small>Transfer exactly</small>
        <div class="amount grad-text">{{ Booking::rupiah($order->total_amount) }}</div>
        <p class="muted small">{{ Booking::priceBreakdown($tickets) }} + unique code {{ $order->unique_code }}. The unique code helps us match your transfer, so please do not round the amount.</p>
        <div class="bank">
          @if (trim($bank) !== '')
            {!! nl2br(e($bank)) !!}
          @else
            Bank account details will be announced by the committee shortly.
          @endif
        </div>
        <p class="deadline">Pay before <strong>{{ \Illuminate\Support\Carbon::parse($order->expires_at)->format('l, j F Y, H:i') }} WIB</strong>. After that your seats are released.</p>

        <form method="POST" action="{{ route('orders.proof', $order->access_token) }}" enctype="multipart/form-data">
          @csrf
          <label class="field">
            <span>Upload your transfer receipt</span>
            <input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            <small class="hint">JPG, PNG, WEBP or PDF, max 5 MB.</small>
            @error('proof')<small class="err">{{ $message }}</small>@enderror
          </label>
          <button class="btn" type="submit">Upload Receipt</button>
        </form>
      </div>
    @endif

    @if ($order->status === 'PAID')
      <div class="grid g2 tickets">
        @foreach ($tickets as $t)
          <div class="card ticket">
            <div class="qr">{!! Booking::qrSvg($t->qr_token) !!}</div>
            <b>Seat {{ $t->seat }}</b>
            <small>{{ $order->studio_name }} &middot; {{ $order->studio_time }}</small>
            <small>{{ $t->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &middot; {{ $t->holder_name }}</small>
            @if ($t->status === 'USED')<span class="pill">Checked in</span>@endif
          </div>
        @endforeach
      </div>
      <div class="center"><a class="btn" href="{{ route('orders.pdf', $order->access_token) }}">Download Invoice &amp; E-Ticket (PDF)</a></div>
    @endif

    @if ($order->status === 'EXPIRED')
      <div class="center"><a class="btn" href="{{ route('tickets') }}">Book Again</a></div>
    @endif

    <p class="muted small" style="text-align:center;margin-top:24px">Questions? WhatsApp {{ config('festival.contact.whatsapp') }} and mention booking code {{ $order->booking_code }}.</p>
  </div>
</section>
@endsection
