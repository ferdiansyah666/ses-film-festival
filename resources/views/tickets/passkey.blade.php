@extends('layouts.site')
@section('title', 'Buy Tickets | SES Short Film Festival')
@section('content')
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>Buy Tickets</h1><p>Exclusively for the SES community.</p></div>
</section>
<section class="paper">
  <div class="wrap">
    <form class="card form narrow" method="POST" action="{{ route('tickets.unlock') }}">
      @csrf
      @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
      <h2>Enter the SES community passkey</h2>
      <p class="muted">The passkey is shared with SES families through the school. It is the same as the SES portal passkey.</p>
      <label class="field">
        <span>Passkey</span>
        <input type="password" name="passkey" required autofocus autocomplete="off" maxlength="100">
        @error('passkey')<small class="err">{{ $message }}</small>@enderror
      </label>
      <button class="btn" type="submit">Continue</button>
      <p class="muted small">Already booked? <a class="link" href="{{ route('orders.find') }}">Find your order</a></p>
    </form>
  </div>
</section>
@endsection
