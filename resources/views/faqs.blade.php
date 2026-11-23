@extends('layouts.site')
@section('title', 'FAQs | SES Short Film Festival')
@section('content')
@include('partials.pagehead', ['title' => 'FAQs', 'sub' => 'Everything you need to know before you book.', 'flip' => true])
<section class="paper">
  <img class="mascot" src="/img/maskot-stand.webp" alt="" width="352" height="720" style="width:170px;right:4%;bottom:120px" loading="lazy">
  <div class="wrap">
    <div class="faq">
      @foreach (config('festival.faqs') as [$q, $a])
        <details class="card"@if($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
      @endforeach
    </div>
    <div class="center"><a class="btn" href="{{ route('tickets') }}">BUY TICKET</a></div>
  </div>
</section>
@endsection
