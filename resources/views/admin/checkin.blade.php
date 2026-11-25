@extends('admin.layout')
@section('title', 'Check-in')
@section('content')
<div class="scan">
  <div class="cam">
    <video id="video" playsinline muted></video>
    <canvas id="canvas" hidden></canvas>
    <button class="btn" id="start" type="button">Mulai kamera</button>
  </div>

  <div class="scanside">
    <div class="card">
      <small class="muted">Sudah masuk / tiket lunas</small>
      <div id="stats">
        @foreach ($stats as $s)<div><small>{{ $s->name }}</small><b>{{ $s->used }} / {{ $s->sold }}</b></div>@endforeach
      </div>
    </div>

    <div class="res" id="result"><span>Arahkan kamera ke QR tiket.</span></div>

    <div class="card">
      <label>Pintu studio ini
        <select id="studio">
          <option value="0">Semua studio</option>
          @foreach ($stats as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
        </select>
      </label>
      <form class="manual" id="manual">
        <label>Kode tiket (cadangan)<input id="token" autocomplete="off" maxlength="64"></label>
        <button class="btn" type="submit">Cek</button>
      </form>
    </div>
  </div>
</div>
@endsection
@push('scripts')
@vite(['resources/js/scanner.js'])
@endpush
