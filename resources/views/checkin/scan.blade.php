<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>Check-in | SES Short Film Festival</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/scanner.css', 'resources/js/scanner.js'])
</head>
<body>
<header class="top">
  <div class="brand"><img src="/img/ses-logo-white.webp" alt="" width="46" height="30"><b>Check-in SFF</b></div>
  <form method="POST" action="{{ route('checkin.logout') }}">@csrf<button type="submit">Keluar</button></form>
</header>
<main class="sc">
  <div>
    <p class="hint">Sudah masuk / tiket lunas</p>
    <div class="stats" id="stats">
      @foreach ($stats as $s)<div><small>{{ $s->name }}</small><b>{{ $s->used }} / {{ $s->sold }}</b></div>@endforeach
    </div>
  </div>

  <div class="res" id="result"><span>Arahkan kamera ke QR tiket.</span></div>

  <div class="cam">
    <video id="video" playsinline muted></video>
    <canvas id="canvas" hidden></canvas>
    <button class="btn" id="start" type="button">Mulai kamera</button>
  </div>

  <label>Pintu studio ini
    <select id="studio">
      <option value="0">Semua studio</option>
      @foreach ($stats as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
    </select>
  </label>

  <form class="manual" id="manual">
    <label>Kode tiket (cadangan)<input id="token" autocomplete="off" maxlength="64"></label>
    <button class="btn" type="submit">Cek</button>
  </form>
</main>
</body>
</html>
