@extends('layouts.site')
@section('title', $f['title'].' | SES Short Film Festival')
@section('content')
<section>
  <div class="wrap">
    <a class="back" href="{{ route('catalogue') }}">&larr; All Films</a>
    <div class="detail">
      <div class="poster">{{ $f['title'] }}</div>
      <div>
        <div class="meta"><span class="pill">{{ $f['duration'] }}</span><span class="pill">{{ $f['class'] }}</span></div>
        <h1>{{ $f['title'] }}</h1>
        <h3>Summary</h3>
        <p>{{ $f['summary'] }}</p>
        <h3>Filmmakers</h3>
        <ul>@foreach ($f['filmmakers'] as $m)<li>{{ $m }}</li>@endforeach</ul>
        <div class="cta" style="margin-top:28px"><a class="btn" href="{{ route('home') }}#tickets">BUY TICKET</a><a class="btn ghost" href="{{ route('catalogue') }}">ALL FILMS</a></div>
      </div>
    </div>
  </div>
</section>
@endsection
