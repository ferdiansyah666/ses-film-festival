@extends('layouts.site')
@section('content')
@php $c = config('festival'); $v = $c['video_url']; @endphp

<section class="hero stars">
  <i class="fs" style="--w:420px;left:-120px;top:420px;transform:rotate(-16deg)"></i>
  <i class="fs blue" style="--w:420px;right:-130px;top:470px;transform:rotate(14deg)"></i>
  <i class="orb" style="--s:76px;left:6%;top:120px"></i>
  <i class="orb" style="--s:96px;right:10%;top:250px"></i>
  <i class="orb" style="--s:26px;left:56%;top:160px"></i>
  <div class="wrap">
    <p class="kicker">{{ $c['title'] }}</p>
    <div class="screen-wrap">
      <div class="screen">
        <h1 class="lockup outline">
          <span class="lk1"><small>SURABAYA<br>EUROPEAN<br>SCHOOL</small><span>SH<i class="o" aria-hidden="true"></i><span class="sr">O</span>RT</span></span>
          FILM FESTIVAL
        </h1>
      </div>
      <img class="audience" src="/img/penonton.webp" alt="" width="1912" height="700">
    </div>
    <div class="hero-info">
      <p class="tagline">{{ $c['tagline'] }}</p>
      <p class="date"><span>SAVE THE DATE</span><i>&middot;</i>{{ strtoupper($c['date']) }}</p>
      <p class="venue">{{ $c['venue'] }}<i>&middot;</i>{{ $c['studios'] }}</p>
      <div class="cta"><a class="btn" href="{{ route('tickets') }}">BUY TICKET</a><a class="btn ghost" href="{{ route('catalogue') }}">CATALOGUE</a></div>
    </div>
  </div>
</section>

<section class="paper">
  <i class="orb" style="--s:60px;right:6%;top:80px"></i>
  <div class="wrap">
    <div class="sec-head"><h2>Highlights</h2></div>
    <div class="grid g4 hl">
      @foreach ($c['highlights'] as [$n, $label])
        <div class="card"><b class="grad-text">{{ $n }}</b><span>{{ $label }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="tiket" id="tickets">
  <i class="orb" style="--s:88px;left:5%;top:140px"></i>
  <div class="wrap">
    <div class="sec-head"><h2>Tickets</h2><p>Exclusively for the SES community. Choose your studio and seat when you book.</p></div>
    <div class="grid g2" style="max-width:908px;margin:0 auto">
      @foreach ($c['tickets'] as $t)
        <div class="card tix {{ $t['feat'] ? 'feat' : '' }}">
          <span @class(['pill', 'grad' => $t['feat']])>{{ $t['name'] }}</span>
          <div class="price">{{ $t['price'] }} <small>/ seat</small></div>
          <ul>@foreach ($t['perks'] as $p)<li>{{ $p }}</li>@endforeach</ul>
          <a @class(['btn', 'ghost' => ! $t['feat']]) href="{{ route('tickets', ['type' => strtolower($t['name'])]) }}">Buy {{ $t['name'] }} Ticket</a>
        </div>
      @endforeach
    </div>
    <div class="callout">Booking requires the <strong>SES community passkey</strong>. Pay by bank transfer, upload your receipt, and your QR ticket will be emailed once verified.</div>
  </div>
  <img class="mascot" src="/img/maskot-wave.webp" alt="" width="475" height="720" style="width:230px;right:3%;bottom:150px" loading="lazy">
</section>

<section class="paper">
  <div class="wrap">
    <div class="about">
      <div>
        <div class="eyebrow">About SFF</div>
        <h2>Bringing Learning to Life: The SES Short Film Festival</h2>
        <p>Our commitment to holistic education and creative expression finds its newest celebration in the inaugural SES Short Film Festival (SFF). Students from Montessori to Secondary level have worked in groups to direct, produce, and star in their own original short films.</p>
        <p>Rather than a competition, the festival is a joyful community celebration and premiere screening. There are no judges, scores, or winners; every single film is honoured and showcased on the big screen.</p>
        <a class="btn ghost sm" href="{{ route('about') }}">Read More</a>
      </div>
      <div class="stage"><i class="orb" style="--s:96px;left:-40px;top:-44px"></i><p>Their Stories.<br>Their Perspectives.<br>Now on the Big Screen.</p><img src="/img/maskot-stand.webp" alt="Festival tiger mascot" width="352" height="720" loading="lazy"></div>
    </div>
  </div>
</section>

<section class="vid">
  <i class="orb" style="--s:72px;left:7%;top:52%"></i><i class="orb" style="--s:40px;right:8%;top:150px"></i>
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

<section class="dark">
  <i class="orb" style="--s:64px;left:6%;top:100px"></i>
  <div class="wrap">
    <div class="sec-head"><h2>Catalogue</h2><p>Ten short films by SES students, from Montessori to Secondary.</p></div>
    <div class="grid g5">
      @foreach (array_slice($c['films'], 0, 5) as $f)
        @include('catalogue._card', ['f' => $f])
      @endforeach
    </div>
    <div class="center"><a class="btn ghost" href="{{ route('catalogue') }}">View All Films</a></div>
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
            <a href="{{ $l['url'] ?? '#' }}" rel="noopener"><img src="{{ $l['logo'] }}" alt="{{ $l['name'] }}" style="max-width:100%;max-height:100%"></a>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</section>
@endif
@endsection
