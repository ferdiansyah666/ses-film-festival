@extends('layouts.site')
@section('title', 'Catalogue | SES Short Film Festival')
@section('content')
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>Catalogue</h1><p>Ten short films by SES students.</p></div>
</section>
<section class="dark on-dark">
  <div class="wrap">
    <div class="grid g-films">
      @foreach (config('festival.films') as $f) @include('catalogue._card', ['f' => $f]) @endforeach
    </div>
    <div class="center"><a class="btn" href="{{ route('home') }}#tickets">BUY TICKET</a></div>
  </div>
</section>
@endsection
