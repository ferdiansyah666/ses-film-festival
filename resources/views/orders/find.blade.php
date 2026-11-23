@extends('layouts.site')
@section('title', 'Find Your Order | SES Short Film Festival')
@section('content')
@include('partials.pagehead', ['title' => 'Find Your Order', 'sub' => 'Check your payment status or get your QR ticket.', 'flip' => true])
<section class="paper">
  <div class="wrap gate">
    <form class="card form" method="POST" action="{{ route('orders.lookup') }}">
      @csrf
      <p class="muted">Enter the email and WhatsApp number you used when booking.</p>
      <label class="field">
        <span>Email</span>
        <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required maxlength="120" autocomplete="email">
        @error('buyer_email')<small class="err">{{ $message }}</small>@enderror
      </label>
      <label class="field">
        <span>WhatsApp number</span>
        <input type="tel" name="buyer_phone" value="{{ old('buyer_phone') }}" required maxlength="20" placeholder="08xx or +62" autocomplete="tel">
        @error('buyer_phone')<small class="err">{{ $message }}</small>@enderror
      </label>
      <button class="btn" type="submit">Find Order</button>
    </form>
    <img src="/img/maskot-stand.webp" alt="" width="352" height="720" style="width:170px">
  </div>
</section>
@endsection
