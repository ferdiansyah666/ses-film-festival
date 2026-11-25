<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Check-in | SES Short Film Festival</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/scanner.css'])
</head>
<body>
<div class="pin">
<img class="logo" src="/img/ses-logo-white.webp" alt="Surabaya European School" width="85" height="56">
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
</div>
</body>
</html>
