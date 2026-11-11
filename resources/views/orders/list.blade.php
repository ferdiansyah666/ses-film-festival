@extends('layouts.site')
@section('title', 'Your Orders | SES Short Film Festival')
@section('content')
@php
  $status = ['PENDING' => 'Waiting for payment', 'WAITING_VERIFY' => 'Receipt received', 'PAID' => 'Paid', 'REJECTED' => 'Not accepted', 'EXPIRED' => 'Expired', 'CANCELLED' => 'Cancelled'];
@endphp
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>Your Orders</h1><p>We found {{ count($orders) }} orders. Choose one to open.</p></div>
</section>
<section class="paper">
  <div class="wrap narrow-wrap">
    @foreach ($orders as $o)
      <a class="card" href="{{ route('orders.show', $o->access_token) }}" style="display:block;color:inherit;text-decoration:none">
        <span class="pill">{{ $status[$o->status] }}</span>
        <h2 style="margin-top:10px">{{ $o->booking_code }}</h2>
        <p class="muted">{{ $o->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &times; {{ $o->qty }} &middot; {{ $o->studio }} &middot; Seats {{ $o->seats }}</p>
      </a>
    @endforeach
  </div>
</section>
@endsection
