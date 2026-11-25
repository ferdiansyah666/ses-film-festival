@extends('admin.layout')
@section('title', 'Seat map')
@section('content')

<div class="filters">
  @foreach ($studios as $s)
    <a class="btn {{ $s->id === $studioId ? '' : 'line' }}" href="{{ route('admin.seats', ['studio' => $s->id]) }}">{{ $s->name }}</a>
  @endforeach
</div>

<form class="card" method="POST" action="{{ route('admin.seats.save') }}">
  @csrf
  <input type="hidden" name="studio_id" value="{{ $studioId }}">
  <p class="muted small" style="margin-bottom:12px">Click an empty seat to close it (for guests, committee, or broken seats), then save. Seats that are already booked cannot be changed here; cancel the order first.</p>
  <div class="legend">
    <span><i class="i-free"></i>On sale</span><span><i class="i-blocked"></i>Closed by committee</span>
    <span><i class="i-held"></i>Held by order</span><span><i class="i-sold"></i>Sold</span>
  </div>
  <div class="map">
    <div class="mgrid" style="--cols:{{ $cols }}">
      @foreach ($rows as $row => $cells)
        <span class="rl">{{ $row }}</span>
        @for ($c = 1; $c <= $cols; $c++)
          @if (isset($cells[$c]))
            @php $s = $cells[$c]; $state = $s->ticket === 'HELD' ? 'held' : ($s->ticket ? 'sold' : ''); @endphp
            <label class="ms {{ $state }}" title="{{ $row.$s->seat_number }}{{ $s->booking_code ? ' · '.$s->booking_code : '' }}" style="margin:0">
              <input type="checkbox" name="blocked[]" value="{{ $s->id }}" @checked(! $s->is_active) @disabled($state)>
              <span>{{ $s->seat_number }}</span>
            </label>
          @else
            <span></span>
          @endif
        @endfor
      @endforeach
    </div>
    <div class="screen">SCREEN</div>
  </div>
  <p style="margin-top:18px"><button class="btn" type="submit">Save seat map</button></p>
</form>
@endsection
