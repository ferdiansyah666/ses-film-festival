<!doctype html>
<html lang="en">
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
      <a href="{{ route('admin.orders') }}" @class(['on' => request()->routeIs('admin.orders*')])>@include('admin.icon', ['n' => 'orders'])Orders</a>
      <a href="{{ route('admin.seats') }}" @class(['on' => request()->routeIs('admin.seats')])>@include('admin.icon', ['n' => 'seats'])Seat map</a>
      <a href="{{ route('admin.checkin') }}" @class(['on' => request()->routeIs('admin.checkin')])>@include('admin.icon', ['n' => 'scan'])Check-in</a>
      <a href="{{ route('admin.settings') }}" @class(['on' => request()->routeIs('admin.settings')])>@include('admin.icon', ['n' => 'settings'])Settings</a>
    </nav>
    <div class="sb-foot">
      <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin.icon', ['n' => 'external'])View site</a>
      <form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">@include('admin.icon', ['n' => 'logout'])Log out</button></form>
    </div>
  </aside>
  <div class="sb-back" id="sbback"></div>

  <div class="content">
    <header class="bar">
      <button class="burger" type="button" id="burger" aria-label="Menu">@include('admin.icon', ['n' => 'menu'])</button>
      <h1>@yield('title')</h1>
      <button class="notif-btn" type="button" id="notif" hidden>Turn on notifications</button>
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

  // Notifikasi Chrome (muncul di pojok kanan bawah Windows) + bunyi saat ada bukti transfer baru.
  // Hanya jalan selama ada tab admin terbuka. Kursor waktu disimpan di localStorage supaya pindah halaman tidak melewatkan upload.
  (() => {
    const N = 'Notification' in window ? Notification : null, btn = document.getElementById('notif');
    const showBtn = () => {
      btn.hidden = !N || N.permission === 'granted';
      btn.disabled = N?.permission === 'denied';
      btn.textContent = btn.disabled ? 'Notifications blocked in Chrome' : 'Turn on notifications';
      btn.title = btn.disabled ? 'Click the icon left of the address bar > Site settings > Notifications > Allow' : '';
    };
    showBtn();
    btn.onclick = () => N.requestPermission().then(showBtn);

    let audio;
    document.addEventListener('pointerdown', () => { audio ||= new AudioContext(); }, { once: true }); // Chrome baru izinkan suara setelah ada klik
    const beep = () => {
      if (!audio || audio.state !== 'running') return;
      [0, .18].forEach(t => {
        const o = audio.createOscillator(), g = audio.createGain();
        o.frequency.value = 880; g.gain.setValueAtTime(.25, audio.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, audio.currentTime + t + .15);
        o.connect(g).connect(audio.destination); o.start(audio.currentTime + t); o.stop(audio.currentTime + t + .16);
      });
    };

    const KEY = 'sff-receipts';
    let state = {};
    try { state = JSON.parse(localStorage.getItem(KEY)) || {}; } catch {}

    async function poll() {
      try {
        const r = await fetch('{{ route('admin.receipts') }}' + (state.since ? '?since=' + encodeURIComponent(state.since) : ''), { headers: { Accept: 'application/json' } });
        if (!r.ok) return;
        const d = await r.json(), seen = state.seen || [];
        const fresh = d.items.filter(o => !seen.includes(o.key));
        state = { since: d.now, seen: d.items.map(o => o.key) };
        try { localStorage.setItem(KEY, JSON.stringify(state)); } catch {}
        if (!fresh.length) return;

        beep();
        if (N?.permission !== 'granted') return;
        const many = fresh.length > 3;
        (many ? [{ code: '', url: '{{ route('admin.orders', ['status' => 'WAITING_VERIFY']) }}' }] : fresh).forEach(o => {
          const n = new N(many ? `${fresh.length} new transfer receipts` : `New transfer receipt: ${o.code}`, {
            body: many ? 'Open the orders list to verify them.' : `${o.name} uploaded a receipt. Click to verify.`,
            icon: '/img/ses-logo-white.webp', tag: o.key || 'many', requireInteraction: true,
          });
          n.onclick = () => { window.focus(); location.href = o.url; n.close(); };
        });
      } catch {}
    }
    poll();
    setInterval(poll, 20000);
  })();
</script>
@else
<main>@yield('content')</main>
@endauth
@stack('scripts')
</body>
</html>
