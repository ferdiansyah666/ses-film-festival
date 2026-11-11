<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Check-in | SES Short Film Festival</title>
@vite(['resources/css/scanner.css'])
</head>
<body>
<form class="card" method="POST" action="{{ route('checkin.unlock') }}">
  @csrf
  <h1>Check-in SFF</h1>
  @if ($enabled)
    <p>Masukkan PIN scanner dari panitia.</p>
    <label>PIN<input type="password" name="pin" inputmode="numeric" autocomplete="off" required autofocus maxlength="30"></label>
    @error('pin')<p class="err">{{ $message }}</p>@enderror
    <button class="btn" type="submit" style="margin-top:12px;width:100%">Masuk</button>
  @else
    <p>Scanner belum diaktifkan. Admin perlu mengisi PIN scanner di menu Pengaturan.</p>
  @endif
</form>
</body>
</html>
