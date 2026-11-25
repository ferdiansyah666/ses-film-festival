<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'SES Short Film Festival')</title>
<meta name="description" content="@yield('description', 'SES Short Film Festival. '.config('festival.title').' '.config('festival.tagline'))">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/site.css', 'resources/js/app.js'])
</head>
<body>
@php $c = config('festival'); $home = route('home'); @endphp
<header class="nav" id="nav">
  <div class="wrap">
    <a class="brand" href="{{ $home }}"><img src="/img/ses-logo-white.webp" alt="Surabaya European School" width="700" height="460"></a>
    <nav>
      <a href="{{ $home }}" @class(['on' => request()->routeIs('home')])>Home</a>
      <a href="{{ $home }}#tickets">Ticket</a>
      <a href="{{ route('about') }}" @class(['on' => request()->routeIs('about')])>About</a>
      <a href="{{ route('faqs') }}" @class(['on' => request()->routeIs('faqs')])>FAQs</a>
      <a href="{{ route('orders.find') }}" @class(['on' => request()->routeIs('orders.*')])>Find My Order</a>
      <a href="{{ $c['school_url'] }}" target="_blank" rel="noopener">SES Website</a>
    </nav>
    <a class="btn sm" href="{{ route('tickets') }}">BUY TICKET</a>
    <button class="burger" type="button" aria-label="Menu" aria-controls="nav" onclick="document.getElementById('nav').classList.toggle('open')">&#9776;</button>
  </div>
</header>

@yield('content')

<footer>
  <div class="wrap">
    <div>
      <a class="endorse" href="{{ $c['school_url'] }}" target="_blank" rel="noopener"><img src="/img/ses-logo-white.webp" alt="Surabaya European School" width="700" height="460"><div><strong>Surabaya European School</strong><small>Official endorsement</small></div></a>
      <p>SES Short Film Festival: {{ ucwords(strtolower($c['title'])) }} {{ $c['tagline'] }}</p>
      <div class="partners">
        <img src="/img/partners/cambridge.webp" alt="Cambridge International School" width="276" height="120" loading="lazy">
        <img src="/img/partners/montessori.webp" alt="Member of Montessori Australia" width="178" height="120" loading="lazy">
        <img src="/img/partners/ipc.webp" alt="International Primary Curriculum" width="120" height="120" loading="lazy">
      </div>
    </div>
    <div><h4>Contact</h4><ul>
      <li><a href="{{ route('orders.find') }}">Find my order</a></li>
      <li><a href="mailto:{{ $c['contact']['email'] }}">{{ $c['contact']['email'] }}</a></li>
      <li><a href="https://wa.me/{{ preg_replace('/\D/', '', $c['contact']['whatsapp']) }}" target="_blank" rel="noopener">WhatsApp {{ $c['contact']['whatsapp'] }}</a></li>
      <li><a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($c['contact']['address']) }}" target="_blank" rel="noopener">{{ $c['contact']['address'] }}</a></li>
    </ul></div>
    <div><h4>Follow us</h4>
      <div class="social">
        <a href="https://www.instagram.com/surabayaeuropeanschool" target="_blank" rel="noopener" aria-label="Instagram @surabayaeuropeanschool" title="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a>
        <a href="https://www.facebook.com/surabayaeuropeanschool" target="_blank" rel="noopener" aria-label="Facebook surabayaeuropeanschool" title="Facebook"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
        <a href="https://www.tiktok.com/@surabayaeuropeanschool" target="_blank" rel="noopener" aria-label="TikTok @surabayaeuropeanschool" title="TikTok"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg></a>
        <a href="{{ $c['school_url'] }}" target="_blank" rel="noopener" aria-label="SES website" title="SES website"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>
        <a href="https://www.surabayaeuropeanschool.com/how-to-apply" target="_blank" rel="noopener" aria-label="Admissions: How to Apply" title="Admissions: How to Apply"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg></a>
      </div>
    </div>
    <i class="orb"></i>
  </div>
  <div class="copy">&copy; {{ date('Y') }} Surabaya European School &middot; SES Short Film Festival</div>
</footer>
</body>
</html>
