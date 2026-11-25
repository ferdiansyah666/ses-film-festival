@extends('layouts.site')
@section('title', 'Choose Your Seats | SES Short Film Festival')
@section('content')
@php
  use App\Support\Booking;
  $type = old('type', $type);
  $studioId = (int) old('studio_id', $studios[0]->id ?? 0);
  $oldSeats = array_map('intval', (array) old('seats', []));
@endphp
@include('partials.pagehead', ['title' => 'Buy Tickets', 'sub' => config('festival.date').' · '.config('festival.venue')])

<section class="paper">
  <div class="wrap">
    <form class="book" id="book" method="POST" action="{{ route('tickets.store') }}" data-type="{{ $type }}"
          data-max-parents="{{ $maxParents }}" data-price-student="{{ $priceStudent }}" data-price-parents="{{ $priceParents }}">
      @csrf

      @if ($errors->any())
        <div class="alert">Please check the highlighted fields below.</div>
      @endif

      <div class="step card">
        <h2><span class="num">1</span> Ticket type</h2>
        <div class="choices">
          <label class="choice">
            <input type="radio" name="type" value="student" @checked($type === 'student')>
            <span><b>Student</b><em>{{ Booking::rupiah($priceStudent) }} / seat</em><small>One seat, your own ID Number</small></span>
          </label>
          <label class="choice">
            <input type="radio" name="type" value="parents" @checked($type === 'parents')>
            <span><b>Parents</b><em>{{ Booking::rupiah($priceParents) }} / seat</em><small>Up to {{ $maxParents }} seats per order</small></span>
          </label>
        </div>
        @error('type')<small class="err">{{ $message }}</small>@enderror
      </div>

      <div class="step card">
        <h2><span class="num">2</span> Studio &amp; seats</h2>
        <div class="choices">
          @foreach ($studios as $s)
            <label class="choice">
              <input type="radio" name="studio_id" value="{{ $s->id }}" @checked($studioId === $s->id)>
              <span><b>{{ $s->name }}</b><em>Starts {{ $s->starts_at }}</em><small>{{ $s->free }} seats available</small></span>
            </label>
          @endforeach
        </div>

        <p class="swipe">Swipe the seat map sideways to see all seats.</p>
        <div class="legend"><span><i class="sw"></i>Available</span><span><i class="sw off"></i>Taken</span><span><i class="sw on"></i>Your choice</span></div>

        @foreach ($studios as $s)
          <div class="seatmap" data-studio="{{ $s->id }}" @if($studioId !== $s->id) hidden @endif>
            <div class="seatgrid" style="--cols:{{ $s->cols }}">
              @foreach ($s->rows as $row => $cells)
                <span class="rowlbl">{{ $row }}</span>
                @for ($c = 1; $c <= $s->cols; $c++)
                  @if (isset($cells[$c]))
                    @php $seat = $cells[$c]; @endphp
                    <label class="seat" title="{{ $row.$seat->seat_number }}">
                      <input type="checkbox" name="seats[]" value="{{ $seat->id }}" data-label="{{ $row.$seat->seat_number }}" data-taken="{{ $seat->available ? 0 : 1 }}"
                             @disabled(! $seat->available || $studioId !== $s->id) @checked($seat->available && in_array($seat->id, $oldSeats, true))>
                      <span>{{ $seat->seat_number }}</span>
                    </label>
                  @else
                    <span class="gap"></span>
                  @endif
                @endfor
              @endforeach
            </div>
            <div class="screen-bar">SCREEN</div>
          </div>
        @endforeach
        @error('seats')<small class="err">{{ $message }}</small>@enderror
        <p class="picked" id="picked">No seat selected yet.</p>
      </div>

      <div class="step card">
        <h2><span class="num">3</span> Your details</h2>
        <div class="fields">
          <label class="field">
            <span class="s-only">Student's full name</span><span class="p-only">Parent's full name</span>
            <input name="buyer_name" value="{{ old('buyer_name') }}" required maxlength="100" autocomplete="name">
            @error('buyer_name')<small class="err">{{ $message }}</small>@enderror
          </label>
          <label class="field s-only">
            <span>ID Number</span>
            <input name="id_number" value="{{ old('id_number') }}" required inputmode="numeric" maxlength="20" autocomplete="off">
            <small class="hint">Your SES student ID Number. One Student ticket per ID Number.</small>
            @error('id_number')<small class="err">{{ $message }}</small>@enderror
          </label>
          <label class="field p-only">
            <span>Child's full name</span>
            <input name="child_name" value="{{ old('child_name') }}" required maxlength="100">
            @error('child_name')<small class="err">{{ $message }}</small>@enderror
          </label>
          <label class="field p-only">
            <span>Child's class</span>
            <select name="class_name" required><option value="">Select class</option>@foreach (range(2, 13) as $y)<option value="Year {{ $y }}" @selected(old('class_name') === "Year $y")>Year {{ $y }}</option>@endforeach</select>
            @error('class_name')<small class="err">{{ $message }}</small>@enderror
          </label>
          <label class="field">
            <span>Email</span>
            <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required maxlength="120" autocomplete="email">
            <small class="hint">Your QR ticket will be sent here.</small>
            @error('buyer_email')<small class="err">{{ $message }}</small>@enderror
          </label>
          <label class="field">
            <span>WhatsApp number</span>
            <input type="tel" name="buyer_phone" value="{{ old('buyer_phone') }}" required maxlength="20" placeholder="08xx or +62" autocomplete="tel">
            @error('buyer_phone')<small class="err">{{ $message }}</small>@enderror
          </label>
        </div>
      </div>

      <div class="summary card glow">
        <div><small>Total</small><b id="total">Rp0</b><small class="note-hold">Your seats are held for {{ $holdHours }} hours after booking while you pay by bank transfer.</small></div>
        <p class="muted small">Your details are used only for this festival's ticketing and are not shared with third parties.</p>
        <button class="btn" type="submit">Book &amp; Pay</button>
      </div>
    </form>
  </div>
</section>

<script>
(() => {
  const f = document.getElementById('book');
  const rp = n => 'Rp' + n.toLocaleString('id-ID');
  const type = () => f.querySelector('[name=type]:checked')?.value || 'student';
  const studio = () => f.querySelector('[name=studio_id]:checked')?.value;
  const limit = () => type() === 'student' ? 1 : +f.dataset.maxParents;
  const checked = () => [...f.querySelectorAll('.seatmap:not([hidden]) [name="seats[]"]:checked')];

  function refresh() {
    const t = type();
    f.dataset.type = t;
    // input di blok yang disembunyikan dimatikan supaya tidak ikut terkirim / tidak memblokir "required"
    f.querySelectorAll('.s-only input').forEach(i => i.disabled = t !== 'student');
    f.querySelectorAll('.p-only input, .p-only select').forEach(i => i.disabled = t !== 'parents');
    let picked = checked();
    while (picked.length > limit()) { picked.pop().checked = false; picked = checked(); }
    const price = t === 'student' ? +f.dataset.priceStudent : +f.dataset.priceParents;
    document.getElementById('picked').textContent = picked.length
      ? `Selected: ${picked.map(i => i.dataset.label).join(', ')} (${picked.length} seat${picked.length > 1 ? 's' : ''})`
      : (t === 'student' ? 'Choose 1 seat.' : `Choose up to ${limit()} seats.`);
    document.getElementById('total').textContent = rp(price * picked.length);
  }

  f.addEventListener('change', e => {
    const el = e.target;
    if (el.name === 'studio_id') {
      f.querySelectorAll('.seatmap').forEach(m => {
        const on = m.dataset.studio === el.value;
        m.hidden = !on;
        m.querySelectorAll('input').forEach(i => {
          if (!on) i.checked = false;
          i.disabled = !on || i.dataset.taken === '1';
        });
      });
    }
    if (el.name === 'seats[]' && el.checked && checked().length > limit()) {
      if (limit() === 1) checked().filter(i => i !== el).forEach(i => i.checked = false);
      else { el.checked = false; alertMax(); }
    }
    refresh();
  });

  let tip;
  function alertMax() {
    const p = document.getElementById('picked');
    p.classList.add('warn');
    clearTimeout(tip); tip = setTimeout(() => p.classList.remove('warn'), 1500);
  }

  refresh();
})();
</script>
@endsection
