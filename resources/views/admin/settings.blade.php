@extends('admin.layout')
@section('title', 'Pengaturan')
@section('content')

<form method="POST" action="{{ route('admin.settings.save') }}" style="max-width:720px">
  @csrf
  <div class="card">
    <h2>Harga &amp; aturan pesan</h2>
    <div class="grid g2" style="gap:0 16px">
      <label>Harga Student (Rp)<input type="number" name="price_student" value="{{ old('price_student', $s['price_student'] ?? '') }}" min="0" required></label>
      <label>Harga Parents (Rp)<input type="number" name="price_parents" value="{{ old('price_parents', $s['price_parents'] ?? '') }}" min="0" required></label>
      <label>Lama tahan kursi (jam)<small>Batas waktu bayar setelah pesan.</small><input type="number" name="hold_hours" value="{{ old('hold_hours', $s['hold_hours'] ?? '') }}" min="1" max="72" required></label>
      <label>Maks kursi per order Parents<small>Student selalu 1 kursi.</small><input type="number" name="max_parents_qty" value="{{ old('max_parents_qty', $s['max_parents_qty'] ?? '') }}" min="1" max="50" required></label>
    </div>
    <p class="muted small">Perubahan harga hanya berlaku untuk order baru.</p>
    @foreach (['price_student', 'price_parents', 'hold_hours', 'max_parents_qty'] as $f)@error($f)<p class="err">{{ $message }}</p>@enderror @endforeach
  </div>

  <div class="card">
    <h2>Rekening tujuan transfer</h2>
    <label>Info rekening<small>Tampil ke pembeli persis seperti ditulis, satu baris per info.</small>
      <textarea name="bank_info" rows="4" maxlength="500" placeholder="Bank BCA&#10;No. rekening 1234567890&#10;a.n. Yayasan ...">{{ old('bank_info', $s['bank_info'] ?? '') }}</textarea>
    </label>
    @error('bank_info')<p class="err">{{ $message }}</p>@enderror
  </div>

  <div class="card">
    <h2>Passkey komunitas</h2>
    <label>Passkey baru<small>Kosongkan kalau tidak diganti. Passkey lama tidak bisa dilihat karena disimpan terenkripsi.</small>
      <input type="text" name="passkey" value="" maxlength="100" autocomplete="off">
    </label>
    @error('passkey')<p class="err">{{ $message }}</p>@enderror
  </div>

  <div class="card">
    <h2>PIN scanner check-in</h2>
    <label>PIN baru<small>Dibagikan ke petugas pintu studio untuk membuka {{ url('/checkin') }}. {{ ($s['scanner_pin_hash'] ?? '') === '' ? 'Scanner belum aktif sebelum PIN diisi.' : 'Kosongkan kalau tidak diganti.' }}</small>
      <input type="text" name="scanner_pin" value="" maxlength="20" autocomplete="off">
    </label>
    @error('scanner_pin')<p class="err">{{ $message }}</p>@enderror
  </div>

  <button class="btn" type="submit">Simpan pengaturan</button>
</form>
@endsection
