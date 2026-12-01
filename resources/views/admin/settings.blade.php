@extends('admin.layout')
@section('title', 'Settings')
@section('content')

<form method="POST" action="{{ route('admin.settings.save') }}" style="max-width:720px">
  @csrf
  <div class="card">
    <h2>Prices &amp; booking rules</h2>
    <div class="grid g2" style="gap:0 16px">
      <label>Student price (Rp)<input type="number" name="price_student" value="{{ old('price_student', $s['price_student'] ?? '') }}" min="0" required></label>
      <label>Parents price (Rp)<input type="number" name="price_parents" value="{{ old('price_parents', $s['price_parents'] ?? '') }}" min="0" required></label>
      <label>Seat hold time (hours)<small>Payment deadline after booking.</small><input type="number" name="hold_hours" value="{{ old('hold_hours', $s['hold_hours'] ?? '') }}" min="1" max="72" required></label>
      <label>Max seats per Parents order<small>Student tickets: up to 5 per order, one per student.</small><input type="number" name="max_parents_qty" value="{{ old('max_parents_qty', $s['max_parents_qty'] ?? '') }}" min="1" max="50" required></label>
    </div>
    <p class="muted small">Price changes only apply to new orders.</p>
    @foreach (['price_student', 'price_parents', 'hold_hours', 'max_parents_qty'] as $f)@error($f)<p class="err">{{ $message }}</p>@enderror @endforeach
  </div>

  <div class="card">
    <h2>Transfer bank account</h2>
    <label>Bank account info<small>Shown to buyers exactly as written, one line per item.</small>
      <textarea name="bank_info" rows="4" maxlength="500" placeholder="Bank name&#10;Account no. 1234567890&#10;Account name ...">{{ old('bank_info', $s['bank_info'] ?? '') }}</textarea>
    </label>
    @error('bank_info')<p class="err">{{ $message }}</p>@enderror
  </div>

  <div class="card">
    <h2>Community passkey</h2>
    <label>New passkey<small>Leave empty to keep the current one. The current passkey cannot be shown because it is stored hashed.</small>
      <input type="text" name="passkey" value="" maxlength="100" autocomplete="off">
    </label>
    @error('passkey')<p class="err">{{ $message }}</p>@enderror
  </div>

  <div class="card">
    <h2>Check-in scanner PIN</h2>
    <label>New PIN<small>Share it with the studio door staff to open {{ url('/checkin') }}. {{ ($s['scanner_pin_hash'] ?? '') === '' ? 'The scanner stays inactive until a PIN is set.' : 'Leave empty to keep the current one.' }}</small>
      <input type="text" name="scanner_pin" value="" maxlength="20" autocomplete="off">
    </label>
    @error('scanner_pin')<p class="err">{{ $message }}</p>@enderror
  </div>

  <button class="btn" type="submit">Save settings</button>
</form>
@endsection
