<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'SES Short Film Festival')</title>
<meta name="description" content="@yield('description', 'SES Short Film Festival. '.config('festival.title').' '.config('festival.tagline'))">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,100..900&family=Pacifico&display=swap" rel="stylesheet">
@vite(['resources/css/site.css', 'resources/js/app.js'])
</head>
<body>
@php $c = config('festival'); $home = route('home'); @endphp
<header class="nav" id="nav">
  <div class="wrap">
    <a class="brand" href="{{ $home }}"><img src="/img/ses-logo-full.webp" alt="Surabaya European School"></a>
    <nav>
      <a href="{{ $home }}" @class(['on' => request()->routeIs('home')])>Home</a>
      <a href="{{ $home }}#tickets">Ticket</a>
      <a href="{{ route('about') }}" @class(['on' => request()->routeIs('about')])>About</a>
      <a href="{{ route('catalogue') }}" @class(['on' => request()->routeIs('catalogue*')])>Catalogue</a>
      <a href="{{ route('faqs') }}" @class(['on' => request()->routeIs('faqs')])>FAQs</a>
    </nav>
    <a class="btn sm" href="{{ route('tickets') }}">BUY TICKET</a>
    <button class="burger" type="button" aria-label="Menu" aria-controls="nav" onclick="document.getElementById('nav').classList.toggle('open')">&#9776;</button>
  </div>
</header>

@yield('content')

<footer>
  <div class="wrap">
    <div>
      <div class="endorse"><img src="/img/ses-logo-full.webp" alt="Surabaya European School"><div><strong style="color:#fff">Surabaya European School</strong><br><small>Official endorsement</small></div></div>
      <p>SES Short Film Festival: {{ ucwords(strtolower($c['title'])) }} {{ $c['tagline'] }}</p>
    </div>
    <div><h4>Contact</h4><ul>
      <li><a href="{{ route('orders.find') }}">Find my order</a></li>
      <li><a href="mailto:{{ $c['contact']['email'] }}">{{ $c['contact']['email'] }}</a></li>
      <li><a href="https://wa.me/{{ preg_replace('/\D/', '', $c['contact']['whatsapp']) }}" target="_blank" rel="noopener">WhatsApp {{ $c['contact']['whatsapp'] }}</a></li>
      <li><a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($c['contact']['address']) }}" target="_blank" rel="noopener">{{ $c['contact']['address'] }}</a></li>
    </ul></div>
    <div><h4>Follow us</h4><ul>
      <li><a href="https://www.instagram.com/surabayaeuropeanschool" target="_blank" rel="noopener">Instagram @surabayaeuropeanschool</a></li>
      <li><a href="https://www.facebook.com/surabayaeuropeanschool" target="_blank" rel="noopener">Facebook surabayaeuropeanschool</a></li>
      <li><a href="https://www.tiktok.com/@surabayaeuropeanschool" target="_blank" rel="noopener">TikTok @surabayaeuropeanschool</a></li>
      <li><a href="https://www.surabayaeuropeanschool.com/how-to-apply" target="_blank" rel="noopener">Admissions: How to Apply</a></li>
    </ul></div>
    <img class="fmask" src="/img/maskot-footer.webp" alt="" loading="lazy">
  </div>
  <div class="copy">&copy; {{ date('Y') }} Surabaya European School &middot; SES Short Film Festival</div>
</footer>
</body>
</html>
