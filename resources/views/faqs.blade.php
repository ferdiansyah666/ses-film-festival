@extends('layouts.site')
@section('title', 'FAQs | SES Short Film Festival')
@section('content')
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>FAQs</h1><p>Everything you need to know before you book.</p></div>
</section>
<section class="paper">
  <img class="deco" src="/img/maskot-faq.webp" alt="" style="width:170px;bottom:30px;right:16px" loading="lazy">
  <div class="wrap">
    <div class="faq">
      @foreach (config('festival.faqs') as [$q, $a])
        <details class="card"><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
      @endforeach
    </div>
    <div class="center"><a class="btn" href="{{ route('home') }}#tickets">BUY TICKET</a></div>
  </div>
</section>
@endsection
