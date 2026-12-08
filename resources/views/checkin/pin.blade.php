<!doctype html>
<html lang="en">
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
    <p>Enter the scanner PIN from the committee.</p>
    <label>PIN<input type="password" name="pin" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" required autofocus maxlength="30"></label>
    @error('pin')<p class="err">{{ $message }}</p>@enderror
    <button class="btn" type="submit" style="margin-top:12px;width:100%">Unlock</button>
  @else
    <p>The scanner is not active yet. An admin needs to set the scanner PIN under Settings.</p>
  @endif
</form>
</div>
</body>
</html>
