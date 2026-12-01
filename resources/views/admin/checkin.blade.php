@extends('admin.layout')
@section('title', 'Check-in')
@section('content')
<div class="scan">
  <div class="cam">
    <video id="video" playsinline muted></video>
    <canvas id="canvas" hidden></canvas>
    <button class="btn" id="start" type="button">Start camera</button>
  </div>

  <div class="scanside">
    <div class="card">
      <small class="muted">Checked in / paid tickets</small>
      <div id="stats">
        @foreach ($stats as $s)<div><small>{{ $s->name }}</small><b>{{ $s->used }} / {{ $s->sold }}</b><small>Snack {{ $s->snack }}</small></div>@endforeach
      </div>
    </div>

    <div class="modes" role="radiogroup" aria-label="Station">
      <label><input type="radio" name="mode" value="entry" checked><span>Entry</span></label>
      <label><input type="radio" name="mode" value="snack"><span>Snack</span></label>
    </div>

    <div class="res" id="result"><span>Point the camera at the ticket QR code.</span></div>

    <div class="card">
      <label id="door">This studio door
        <select id="studio">
          <option value="0">All studios</option>
          @foreach ($stats as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
        </select>
      </label>
      <form class="manual" id="manual">
        <label>Manual code (if the QR can't be scanned)<input id="token" autocomplete="off" autocapitalize="characters" maxlength="64" placeholder="SFF2D9QR8"></label>
        <button class="btn" type="submit">Check</button>
      </form>
    </div>
  </div>
</div>
@endsection
@push('scripts')
@vite(['resources/js/scanner.js'])
@endpush
