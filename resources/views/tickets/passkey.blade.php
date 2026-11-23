@extends('layouts.site')
@section('title', 'Buy Tickets | SES Short Film Festival')
@section('content')
@include('partials.pagehead', ['title' => 'Buy Tickets', 'sub' => 'Exclusively for the SES community.', 'flip' => true])
<section class="paper">
  <div class="wrap gate">
    <form class="card form" method="POST" action="{{ route('tickets.unlock') }}">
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
    <img src="/img/maskot-wave.webp" alt="" width="475" height="720">
  </div>
</section>
@endsection
