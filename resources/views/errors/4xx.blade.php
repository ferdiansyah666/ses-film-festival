{{-- Tampilan error 4xx bersama. Dipanggil dari 404/419/429.blade.php karena Laravel punya view bawaan untuk kode itu yang dicek duluan. --}}
@extends('layouts.site')
@php
  $code = $exception->getStatusCode();
  [$title, $sub] = [
    404 => ['Page Not Found', 'The page you are looking for does not exist or has moved.'],
    419 => ['Page Expired', 'This page was open too long. Please go back and try again.'],
    429 => ['Too Many Attempts', 'Please wait a moment before trying again.'],
  ][$code] ?? ['Something Went Wrong', 'Please go back and try again.'];
@endphp
@section('title', $title.' | SES Short Film Festival')
@section('content')
@include('partials.pagehead', ['eyebrow' => 'Error '.$code, 'title' => $title, 'sub' => $sub])
<section class="paper">
  <div class="wrap cta center"><a class="btn" href="{{ route('home') }}">Back to Home</a></div>
</section>
@endsection
