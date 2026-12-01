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
            <span><b>Student</b><em>{{ Booking::rupiah($priceStudent) }} / seat</em><small>One seat for one SES student</small></span>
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
          {{-- Student: pilih nama sendiri dari daftar siswa; ID Number ikut terkirim lewat input tersembunyi --}}
          <div class="field s-only pick">
            <label for="pick-student">Student's full name</label>
            <div class="pick-box">
            <input id="pick-student" value="{{ $type === 'student' ? old('pick_student') : '' }}" name="pick_student" required maxlength="100" autocomplete="off"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sug-student" placeholder="Start typing your name">
            <input type="hidden" name="id_number" value="{{ $type === 'student' ? old('id_number') : '' }}">
            <ul class="suggest" id="sug-student" role="listbox" hidden></ul>
            </div>
            <small class="hint pick-info">Choose your name from the list. One Student ticket per student.</small>
            @error('id_number')<small class="err">{{ $message }}</small>@enderror
          </div>
          <label class="field p-only">
            <span>Parent's full name</span>
            <input name="buyer_name" value="{{ $type === 'parents' ? old('buyer_name') : '' }}" required maxlength="100" autocomplete="name">
            @error('buyer_name')<small class="err">{{ $message }}</small>@enderror
          </label>
          <div class="field p-only pick">
            <label for="pick-child">Child's full name</label>
            <div class="pick-box">
            <input id="pick-child" value="{{ $type === 'parents' ? old('pick_child') : '' }}" name="pick_child" required maxlength="100" autocomplete="off"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sug-child" placeholder="Start typing your child's name">
            <input type="hidden" name="child_id_number" value="{{ $type === 'parents' ? old('child_id_number') : '' }}">
            <ul class="suggest" id="sug-child" role="listbox" hidden></ul>
            </div>
            <small class="hint pick-info">Choose your child's name from the list. The class is filled in automatically.</small>
            @error('child_id_number')<small class="err">{{ $message }}</small>@enderror
          </div>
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

  // Saran nama dari daftar siswa. Nama wajib dipilih dari daftar; ID Number masuk ke input tersembunyi.
  const roster = @json($roster);
  const norm = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  f.querySelectorAll('.pick').forEach(box => {
    const input = box.querySelector('[role=combobox]'), hidden = box.querySelector('input[type=hidden]');
    const list = box.querySelector('.suggest'), info = box.querySelector('.pick-info'), infoText = info.textContent;
    const MSG = 'Please choose a name from the list.';
    let items = [], active = -1;

    const open = on => { list.hidden = !on; input.setAttribute('aria-expanded', on); };
    const choose = s => {
      input.value = s.name; hidden.value = s.id_number; input.setCustomValidity('');
      info.textContent = `ID Number ${s.id_number} · Year ${s.year}`; info.classList.add('ok');
      open(false);
    };
    const mark = () => list.querySelectorAll('[role=option]').forEach((li, i) => {
      li.classList.toggle('on', i === active);
      if (i === active) { input.setAttribute('aria-activedescendant', li.id); li.scrollIntoView({ block: 'nearest' }); }
    });
    const render = () => {
      const typed = input.value.trim(), words = norm(typed).split(/\s+/).filter(Boolean);
      items = typed.length >= 2 ? roster.filter(s => words.every(w => norm(s.name).includes(w))).slice(0, 8) : [];
      active = -1; input.removeAttribute('aria-activedescendant'); list.innerHTML = '';
      items.forEach((s, i) => {
        const li = document.createElement('li');
        li.id = list.id + '-' + i; li.setAttribute('role', 'option');
        li.append(Object.assign(document.createElement('b'), { textContent: s.name }),
                  Object.assign(document.createElement('small'), { textContent: `Year ${s.year} · ID ${s.id_number}` }));
        li.addEventListener('mousedown', e => { e.preventDefault(); choose(s); });
        list.append(li);
      });
      if (typed.length >= 2 && !items.length) list.append(Object.assign(document.createElement('li'), { className: 'none', textContent: 'No student found. Please check the spelling.' }));
      open(typed.length >= 2);
    };

    input.addEventListener('input', () => {
      hidden.value = ''; info.textContent = infoText; info.classList.remove('ok');
      input.setCustomValidity(input.value.trim() ? MSG : '');
      render();
    });
    input.addEventListener('keydown', e => {
      if (list.hidden || !items.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); active = (active + (e.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length; mark(); }
      else if (e.key === 'Enter') { e.preventDefault(); choose(items[Math.max(active, 0)]); }
      else if (e.key === 'Escape') open(false);
    });
    input.addEventListener('blur', () => open(false));
    input.addEventListener('focus', () => { if (!hidden.value) render(); });

    // setelah error validasi: pulihkan pilihan sebelumnya
    const prev = roster.find(s => s.id_number === hidden.value);
    if (prev) choose(prev); else { hidden.value = ''; input.setCustomValidity(input.value.trim() ? MSG : ''); }
  });

  refresh();
})();
</script>
@endsection
