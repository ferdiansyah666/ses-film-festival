@extends('layouts.site')
@section('title', 'Your Orders | SES Short Film Festival')
@section('content')
@php
  $status = ['PENDING' => 'Waiting for payment', 'WAITING_VERIFY' => 'Receipt received', 'PAID' => 'Paid', 'REJECTED' => 'Not accepted', 'EXPIRED' => 'Expired', 'CANCELLED' => 'Cancelled'];
@endphp
@include('partials.pagehead', ['title' => 'Your Orders', 'sub' => 'We found '.count($orders).' orders. Choose one to open.'])
<section class="paper">
  <div class="wrap narrow-wrap">
    @foreach ($orders as $o)
      <a class="card order-row" href="{{ route('orders.show', $o->access_token) }}"><div>
        <span @class(['pill', 'grad' => $o->status === 'PAID'])>{{ $status[$o->status] }}</span>
        <h2>{{ $o->booking_code }}</h2>
        <p class="muted">{{ $o->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &times; {{ $o->qty }} &middot; {{ $o->studio }} &middot; Seats {{ $o->seats }}</p>
      </div><i aria-hidden="true">&rarr;</i></a>
    @endforeach
  </div>
</section>
@endsection
