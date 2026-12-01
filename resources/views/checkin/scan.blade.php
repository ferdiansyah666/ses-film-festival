<!doctype html>
<html lang="en">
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
  <form method="POST" action="{{ route('checkin.logout') }}">@csrf<button type="submit">Log out</button></form>
</header>
<main class="sc">
  <div class="modes" role="radiogroup" aria-label="Station">
    <label><input type="radio" name="mode" value="entry" checked><span>Entry</span></label>
    <label><input type="radio" name="mode" value="snack"><span>Snack</span></label>
  </div>

  <div>
    <p class="hint">Checked in / paid tickets</p>
    <div class="stats" id="stats">
      @foreach ($stats as $s)<div><small>{{ $s->name }}</small><b>{{ $s->used }} / {{ $s->sold }}</b><small>Snack {{ $s->snack }}</small></div>@endforeach
    </div>
  </div>

  <div class="res" id="result"><span>Point the camera at the ticket QR code.</span></div>

  <div class="cam">
    <video id="video" playsinline muted></video>
    <canvas id="canvas" hidden></canvas>
    <button class="btn" id="start" type="button">Start camera</button>
  </div>

  <label id="door">This studio door
    <select id="studio">
      <option value="0">All studios</option>
      @foreach ($stats as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
    </select>
  </label>

  <form class="manual" id="manual">
    <label>Manual code (if the QR can't be scanned)<input id="token" autocomplete="off" autocapitalize="characters" maxlength="64" placeholder="SFF2D9QR8"></label>
    <button class="btn" type="submit">Check</button>
  </form>
</main>
</body>
</html>
