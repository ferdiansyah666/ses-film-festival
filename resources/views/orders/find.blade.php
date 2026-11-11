@extends('layouts.site')
@section('title', 'Find Your Order | SES Short Film Festival')
@section('content')
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>Find Your Order</h1><p>Check your payment status or get your QR ticket.</p></div>
</section>
<section class="paper">
  <div class="wrap">
    <form class="card form narrow" method="POST" action="{{ route('orders.lookup') }}">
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
  </div>
</section>
@endsection
