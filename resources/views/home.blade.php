@extends('layouts.site')
@section('content')
@php $c = config('festival'); @endphp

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
      <div class="cta"><a class="btn" href="{{ route('tickets') }}">BUY TICKET</a></div>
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
    <div class="callout">Booking requires the <strong>SES community passkey</strong>. Pay by bank transfer, upload your receipt, and your QR ticket appears on your order page once verified, and we will let you know via WhatsApp.</div>
  </div>
  <img class="mascot" src="/img/maskot-wave.webp" alt="" width="475" height="720" style="width:230px;right:3%;bottom:150px" loading="lazy">
</section>

<section class="paper" id="snack">
  <div class="wrap">
    <div class="about">
      <div class="snack-pic">
        <img src="/img/snack-combo.webp" alt="Snack combo: popcorn, soft drink and Stixx" width="1112" height="922" loading="lazy">
      </div>
      <div>
        <div class="eyebrow">Included with every ticket</div>
        <h2>Your Snack Combo</h2>
        <p>Every Student and Parents ticket comes with a snack combo to enjoy during the screening.</p>
        <ul class="combo">
          <li><b>01</b>Popcorn Salt Kids</li>
          <li><b>02</b>Softdrink Kids</li>
          <li><b>03</b>Stixx</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="paper">
  <div class="wrap">
    <div class="about">
      <div>
        <div class="eyebrow">About SFF</div>
        <h2>Bringing Learning to Life: The SES Short Film Festival</h2>
        <p>Our commitment to the arts and creative expression has seen us embark on a bold new adventure: the inaugural SES Film Festival. Students and staff throughout the school have gone above and beyond to create short films that embody our school motto of Open Eyes, Open Minds, Open Hearts.</p>
        <p>The idea of presenting our students on the big screen has become a reality through countless hours of writing, producing, directing, filming, acting and editing. Our students have learned to work collaboratively while exploring the technical aspects of filmmaking in a hands-on way. Seeing their creations come to life in a real cinema is a once-in-a-lifetime opportunity for everyone involved, and we hope that watching our students on the big screen will be just as memorable for our families and the wider school community.</p>
        <div class="cta" style="justify-content:flex-start">
          <a class="btn sm" href="{{ route('about') }}">Read More</a>
          <a class="btn ghost sm" href="{{ $c['school_url'] }}" target="_blank" rel="noopener">Visit SES Website</a>
        </div>
      </div>
      <div class="stage"><i class="orb" style="--s:96px;left:-40px;top:-44px"></i><p>Their Stories.<br>Their Perspectives.<br>Now on the Big Screen.</p><img src="/img/maskot-stand.webp" alt="Festival tiger mascot" width="352" height="720" loading="lazy"></div>
    </div>
  </div>
</section>

<section class="paper">
  <div class="wrap">
    <div class="sec-head"><h2>Sponsorship</h2><p>Proudly supported by our partners and sponsors.</p></div>
    <div class="logorow">
      @foreach ($c['sponsors'] as $sp)
        <a @class(['ondark' => $sp['dark'] ?? false]) @if ($sp['url']) href="{{ $sp['url'] }}" rel="noopener" @endif title="{{ $sp['name'] }}">
          @if ($sp['logo'])<img src="{{ $sp['logo'] }}" alt="{{ $sp['name'] }}" style="max-width:100%;max-height:100%">@else<span>Logo</span>@endif
        </a>
      @endforeach
    </div>
  </div>
</section>
@endsection
