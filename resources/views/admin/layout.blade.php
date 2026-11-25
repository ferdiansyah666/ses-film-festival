<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') | Admin SFF</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/admin.css'])
</head>
<body>
@auth
<div class="shell">
  <aside class="sb" id="sb">
    <div class="sb-brand"><img src="/img/ses-logo-white.webp" alt="" width="52" height="34"><div><b>SES Short Film Festival</b><small>Admin panel</small></div></div>
    <nav>
      <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>@include('admin.icon', ['n' => 'dash'])Dashboard</a>
      <a href="{{ route('admin.orders') }}" @class(['on' => request()->routeIs('admin.orders*')])>@include('admin.icon', ['n' => 'orders'])Order</a>
      <a href="{{ route('admin.seats') }}" @class(['on' => request()->routeIs('admin.seats')])>@include('admin.icon', ['n' => 'seats'])Denah kursi</a>
      <a href="{{ route('admin.checkin') }}" @class(['on' => request()->routeIs('admin.checkin')])>@include('admin.icon', ['n' => 'scan'])Check-in</a>
      <a href="{{ route('admin.settings') }}" @class(['on' => request()->routeIs('admin.settings')])>@include('admin.icon', ['n' => 'settings'])Pengaturan</a>
    </nav>
    <div class="sb-foot">
      <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin.icon', ['n' => 'external'])Lihat situs</a>
      <form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">@include('admin.icon', ['n' => 'logout'])Keluar</button></form>
    </div>
  </aside>
  <div class="sb-back" id="sbback"></div>

  <div class="content">
    <header class="bar">
      <button class="burger" type="button" id="burger" aria-label="Menu">@include('admin.icon', ['n' => 'menu'])</button>
      <h1>@yield('title')</h1>
      <span class="who">{{ auth()->user()->name }}</span>
    </header>
    <main>
      @foreach (['ok', 'err'] as $f)
        @if (session($f))<div class="flash {{ $f }}">{{ session($f) }}</div>@endif
      @endforeach
      @yield('content')
    </main>
  </div>
</div>
<script>
  const sb = document.getElementById('sb'), back = document.getElementById('sbback');
  const toggle = open => { sb.classList.toggle('open', open); back.classList.toggle('open', open); };
  document.getElementById('burger').onclick = () => toggle(!sb.classList.contains('open'));
  back.onclick = () => toggle(false);
</script>
@else
<main>@yield('content')</main>
@endauth
@stack('scripts')
</body>
</html>
