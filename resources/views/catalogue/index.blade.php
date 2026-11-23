@extends('layouts.site')
@section('title', 'Catalogue | SES Short Film Festival')
@section('content')
@include('partials.pagehead', ['title' => 'Catalogue', 'sub' => 'Ten short films by SES students.'])
<section class="paper">
  <i class="orb" style="--s:56px;right:5%;top:60px"></i>
  <div class="wrap">
    <div class="grid g-films">
      @foreach (config('festival.films') as $f) @include('catalogue._card', ['f' => $f]) @endforeach
    </div>
    <div class="center"><a class="btn" href="{{ route('tickets') }}">BUY TICKET</a></div>
  </div>
</section>
@endsection
