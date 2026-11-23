@extends('layouts.site')
@section('title', $f['title'].' | SES Short Film Festival')
@section('content')
<section class="detail-sec">
  <i class="orb" style="--s:72px;right:8%;top:120px"></i>
  <div class="wrap">
    <a class="back" href="{{ route('catalogue') }}">&larr; All Films</a>
    <div class="detail">
      <div class="poster">
        @if (! empty($f['poster']))<img src="{{ $f['poster'] }}" alt="Poster of {{ $f['title'] }}" width="600" height="900">@endif
      </div>
      <div>
        <div class="meta"><span class="pill">{{ $f['duration'] }}</span><span class="pill">{{ $f['class'] }}</span></div>
        <h1 class="outline">{{ $f['title'] }}</h1>
        <h3>Summary</h3>
        <p>{{ $f['summary'] }}</p>
        <h3>Filmmakers</h3>
        <ul class="dots">@foreach ($f['filmmakers'] as $m)<li>{{ $m }}</li>@endforeach</ul>
        <div class="cta"><a class="btn" href="{{ route('tickets') }}">BUY TICKET</a><a class="btn ghost" href="{{ route('catalogue') }}">ALL FILMS</a></div>
      </div>
    </div>
  </div>
</section>
@endsection
