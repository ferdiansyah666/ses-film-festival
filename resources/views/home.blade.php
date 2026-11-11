@extends('layouts.site')
@section('content')
@php $c = config('festival'); $v = $c['video_url']; @endphp

<section class="hero">
  <span class="spark" style="top:60px;left:46%"></span><span class="spark" style="top:150px;right:42px;width:34px;height:34px"></span>
  <div class="wrap">
    <div>
      <img class="lockup" src="/img/sff-lockup.webp" alt="SES Short Film Festival" width="1200" height="514">
      <h1 class="title">BIG IDEAS.<br>BIG SCREEN.</h1>
      <div class="tagline">{{ $c['tagline'] }}</div>
      <div class="date-ticket"><small>SAVE THE DATE</small><b>{{ $c['date'] }}</b></div>
      <div class="venue">{{ $c['venue'] }}<span>{{ $c['studios'] }}</span></div>
      <div class="cta"><a class="btn" href="#tickets">BUY TICKET</a><a class="btn ghost" href="{{ route('catalogue') }}">CATALOGUE</a></div>
    </div>
    <div class="art"><img src="/img/maskot-hero-v2.webp" alt="Festival tiger mascot" width="900" height="1125"></div>
  </div>
  <div class="strip">{{ $c['date'] }} &nbsp;&bull;&nbsp; Their Stories. Their Perspectives. Now on the Big Screen. &nbsp;&bull;&nbsp; Big Ideas. Big Screen.</div>
</section>

<section class="paper">
  <span class="sq" style="top:60px;right:60px"></span>
  <div class="wrap">
    <div class="sec-head"><h2>Highlights</h2></div>
    <div class="grid g4 hl">
      @foreach ($c['highlights'] as [$n, $label])
        <div class="card"><b>{{ $n }}</b><span>{{ $label }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="tiket" id="tickets">
  <span class="spark" style="top:60px;left:60px"></span>
  <img class="deco" src="/img/maskot-tiket.webp" alt="" style="width:260px;bottom:0;right:16px" loading="lazy">
  <img class="deco" src="/img/prop-tiket.webp" alt="" style="width:120px;bottom:40px;left:50px;transform:rotate(-12deg)" loading="lazy">
  <div class="wrap">
    <div class="sec-head on-dark"><h2>Tickets</h2><p>Exclusively for the SES community. Choose your studio and seat when you book.</p></div>
    <div class="grid g2" style="max-width:820px;margin:0 auto">
      @foreach ($c['tickets'] as $t)
        <div class="card tix {{ $t['feat'] ? 'feat' : '' }}">
          <span class="pill" style="align-self:flex-start">{{ $t['name'] }}</span>
          <div class="price">{{ $t['price'] }} <small>/ seat</small></div>
          <ul>@foreach ($t['perks'] as $p)<li>{{ $p }}</li>@endforeach</ul>
          {{-- tujuan tombol diganti ke gerbang passkey saat fase tiket dibangun --}}
          <a class="btn" href="#tickets">Buy {{ $t['name'] }} Ticket</a>
        </div>
      @endforeach
    </div>
    <div class="callout">Booking requires the <strong>SES community passkey</strong>. Pay by bank transfer, upload your receipt, and your QR ticket will be emailed once verified.</div>
  </div>
</section>

<section>
  <span class="sq p" style="top:60px;right:50px"></span>
  <div class="wrap">
    <div class="about">
      <div>
        <div class="eyebrow">About SFF</div>
        <h2>Bringing Learning to Life: The SES Short Film Festival</h2>
        <p>Our commitment to holistic education and creative expression finds its newest celebration in the inaugural SES Short Film Festival (SFF). Students from Montessori to Secondary level have worked in groups to direct, produce, and star in their own original short films.</p>
        <p>Rather than a competition, the festival is a joyful community celebration and premiere screening. There are no judges, scores, or winners; every single film is honoured and showcased on the big screen.</p>
        <a class="btn more" href="{{ route('about') }}">Read More</a>
      </div>
      <div class="stage"><img src="/img/kursi-sutradara-v2.webp" alt="Director's chair" loading="lazy"></div>
    </div>
  </div>
</section>

<section class="paper">
  <img class="deco" src="/img/maskot-kamera.webp" alt="" style="width:170px;bottom:30px;right:16px" loading="lazy">
  <div class="wrap">
    <div class="sec-head"><h2>Official Video</h2></div>
    <div class="video">
      @if ($v)
        <iframe src="{{ $v }}" title="SES Short Film Festival official video" loading="lazy" allowfullscreen></iframe>
      @else
        <div class="play"></div>
      @endif
    </div>
    @unless ($v)<p class="cap">Official video coming soon.</p>@endunless
  </div>
</section>

<section class="dark on-dark">
  <img class="deco" src="/img/prop-reel.webp" alt="" style="width:130px;top:60px;left:40px" loading="lazy">
  <img class="deco" src="/img/prop-popcorn.webp" alt="" style="width:120px;top:60px;right:44px" loading="lazy">
  <div class="wrap">
    <div class="sec-head"><h2>Catalogue</h2><p>Ten short films by SES students, from Montessori to Secondary.</p></div>
    <div class="grid g5">
      @foreach (array_slice($c['films'], 0, 5) as $f)
        @include('catalogue._card', ['f' => $f])
      @endforeach
    </div>
    <div class="center"><a class="btn" href="{{ route('catalogue') }}">View All Films</a></div>
  </div>
</section>

@if (array_filter($c['organisers']))
<section class="paper">
  <div class="wrap">
    <div class="sec-head"><h2>Organisers, Partners &amp; Sponsors</h2></div>
    @foreach (array_filter($c['organisers']) as $group => $logos)
      <div class="lgroup"><h4>{{ $group }}</h4>
        <div class="logorow">
          @foreach ($logos as $l)
            <a class="ph" href="{{ $l['url'] ?? '#' }}" rel="noopener"><img src="{{ $l['logo'] }}" alt="{{ $l['name'] }}" style="max-width:100%;max-height:100%"></a>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</section>
@endif
@endsection
