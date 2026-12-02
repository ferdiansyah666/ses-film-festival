@extends('layouts.site')
@section('title', 'Choose Your Seats | SES Short Film Festival')
@section('content')
@php
  use App\Support\Booking;
  $studentQty = (int) old('student_qty', $type === 'student' ? 1 : 0);
  $parentsQty = (int) old('parents_qty', $type === 'parents' ? 1 : 0);
  $studioId = (int) old('studio_id', $studios[0]->id ?? 0);
  $oldSeats = array_map('intval', (array) old('seats', []));
  $oldStudents = (array) old('students', []);
@endphp
@include('partials.pagehead', ['title' => 'Buy Tickets', 'sub' => config('festival.date').' · '.config('festival.venue')])

<section class="paper">
  <div class="wrap">
    <form class="book" id="book" method="POST" action="{{ route('tickets.store') }}"
          data-price-student="{{ $priceStudent }}" data-price-parents="{{ $priceParents }}">
      @csrf

      @if ($errors->any())
        <div class="alert">Please check the highlighted fields below.</div>
      @endif

      <div class="step card">
        <h2><span class="num">1</span> How many tickets?</h2>
        <div class="qtys">
          @foreach ([['student_qty', 'Student', $priceStudent, $maxStudents, $studentQty, "For SES students. One ticket per student; choose each name in step 3."],
                     ['parents_qty', 'Parents', $priceParents, $maxParents, $parentsQty, "For parents and family. Up to $maxParents per order."]] as [$name, $label, $price, $max, $val, $desc])
            <div class="qty">
              <div><b>{{ $label }}</b><em>{{ Booking::rupiah($price) }} / seat</em><small>Price includes popcorn, drink and stixx.<br>{{ $desc }}</small></div>
              <div class="stepper">
                <button type="button" data-step="-1" aria-label="Fewer {{ $label }} tickets">&minus;</button>
                <input type="number" name="{{ $name }}" value="{{ $val }}" min="0" max="{{ $max }}" inputmode="numeric" aria-label="{{ $label }} tickets">
                <button type="button" data-step="1" aria-label="More {{ $label }} tickets">+</button>
              </div>
            </div>
          @endforeach
        </div>
        @error('student_qty')<small class="err">{{ $message }}</small>@enderror
        @error('parents_qty')<small class="err">{{ $message }}</small>@enderror
        <p class="seats-total" id="seats-total"></p>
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
        <div class="legend"><span><i class="sw"></i>Available</span><span><i class="sw pend"></i>Pending payment</span><span><i class="sw off"></i>Sold</span><span><i class="sw on"></i>Your choice</span></div>

        @foreach ($studios as $s)
          <div class="seatmap" data-studio="{{ $s->id }}" @if($studioId !== $s->id) hidden @endif>
            <div class="seatgrid" style="--cols:{{ $s->cols }}">
              @foreach ($s->rows as $row => $cells)
                <span class="rowlbl">{{ $row }}</span>
                @for ($c = 1; $c <= $s->cols; $c++)
                  @if (isset($cells[$c]))
                    @php $seat = $cells[$c]; @endphp
                    <label class="seat" title="{{ $row.$seat->seat_number }}{{ $seat->pending ? ' (pending payment)' : '' }}">
                      <input type="checkbox" name="seats[]" value="{{ $seat->id }}" data-label="{{ $row.$seat->seat_number }}" data-taken="{{ $seat->available ? 0 : 1 }}" data-pending="{{ $seat->pending ? 1 : 0 }}"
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

        <div class="group">
          <h3>Booked by</h3>
          <p class="hint">The person paying. QR tickets and updates go to this WhatsApp number and email.</p>
          <div class="fields">
            <label class="field">
              <span>Your full name</span>
              <input name="buyer_name" value="{{ old('buyer_name') }}" required maxlength="100" autocomplete="name">
              @error('buyer_name')<small class="err">{{ $message }}</small>@enderror
            </label>
            <label class="field">
              <span>WhatsApp number</span>
              <input type="tel" name="buyer_phone" value="{{ old('buyer_phone') }}" required maxlength="20" placeholder="08xx or +62" autocomplete="tel">
              <small class="hint">Your QR tickets will be sent here.</small>
              @error('buyer_phone')<small class="err">{{ $message }}</small>@enderror
            </label>
            <label class="field">
              <span>Email</span>
              <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required maxlength="120" autocomplete="email">
              @error('buyer_email')<small class="err">{{ $message }}</small>@enderror
            </label>
          </div>
        </div>

        {{-- Satu field per tiket Student (maks {{ $maxStudents }}), sisanya disembunyikan JS sesuai jumlah --}}
        <div class="group" id="g-students">
          <h3>Student tickets (<span class="n-student">{{ $studentQty }}</span>)</h3>
          <p class="hint">Type each student's name and choose it from the list. One Student ticket per student.</p>
          @error('students')<small class="err">{{ $message }}</small>@enderror
          <div class="fields">
            @for ($i = 0; $i < $maxStudents; $i++)
              <div class="field pick stu">
                <label for="pick-s{{ $i }}">Student {{ $i + 1 }}</label>
                <div class="pick-box">
                  <input id="pick-s{{ $i }}" name="pick_students[{{ $i }}]" value="{{ old("pick_students.$i") }}" required maxlength="100" autocomplete="off"
                         role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sug-s{{ $i }}" placeholder="Start typing a name">
                  <input type="hidden" name="students[{{ $i }}]" value="{{ $oldStudents[$i] ?? '' }}">
                  <ul class="suggest" id="sug-s{{ $i }}" role="listbox" hidden></ul>
                </div>
                <small class="hint pick-info">Choose a name from the list.</small>
                @error("students.$i")<small class="err">{{ $message }}</small>@enderror
              </div>
            @endfor
          </div>
        </div>

        <div class="group" id="g-parents">
          <h3>Parents tickets (<span class="n-parents">{{ $parentsQty }}</span>)</h3>
          <p class="hint">{{ Booking::rupiah($priceParents) }} per seat.</p>
          <div class="pnote" id="parents-note">
            <b>No extra details needed for Parents tickets.</b>
            <span>Your children are already listed on the Student tickets above.</span>
          </div>
          <div class="fields" id="parents-child">
            <div class="field pick">
              <label for="pick-child">Child's full name</label>
              <div class="pick-box">
                <input id="pick-child" name="pick_child" value="{{ old('pick_child') }}" required maxlength="100" autocomplete="off"
                       role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sug-child" placeholder="Start typing your child's name">
                <input type="hidden" name="child_id_number" value="{{ old('child_id_number') }}">
                <ul class="suggest" id="sug-child" role="listbox" hidden></ul>
              </div>
              <small class="hint pick-info">Choose your child's name from the list. The class is filled in automatically.</small>
              @error('child_id_number')<small class="err">{{ $message }}</small>@enderror
            </div>
          </div>
        </div>
      </div>

      <div class="summary card glow">
        <div><small>Total</small><b id="total">Rp0</b><small class="note-hold">Your seats are held for {{ $holdHours }} hours after booking while you pay by bank transfer.</small></div>
        <div class="breakdown" id="breakdown"></div>
        <button class="btn" type="submit">Book &amp; Pay</button>
      </div>
    </form>
  </div>
</section>

<script>
(() => {
  const f = document.getElementById('book');
  const $ = s => f.querySelector(s), $$ = s => [...f.querySelectorAll(s)];
  const rp = n => 'Rp' + n.toLocaleString('id-ID');
  const qty = n => Math.max(0, Math.min(+$(`[name=${n}]`).max, parseInt($(`[name=${n}]`).value) || 0));
  const checked = () => $$('.seatmap:not([hidden]) [name="seats[]"]:checked');
  const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;
  let total = 0;

  function refresh() {
    const sq = qty('student_qty'), pq = qty('parents_qty');
    $('[name=student_qty]').value = sq; $('[name=parents_qty]').value = pq;
    total = sq + pq;

    // kursi lebih dari jumlah tiket dilepas dari belakang
    let picked = checked();
    while (picked.length > total) { picked.pop().checked = false; picked = checked(); }

    // field siswa sejumlah tiket Student; input di bagian tersembunyi dimatikan (tidak terkirim, tidak memblokir "required")
    $$('.pick.stu').forEach((box, i) => { box.hidden = i >= sq; box.querySelectorAll('input').forEach(x => x.disabled = i >= sq); });
    $('#g-students').hidden = !sq;
    $('#g-parents').hidden = !pq;
    $('#parents-note').hidden = !sq;
    $('#parents-child').hidden = !!sq;
    $$('#parents-child input').forEach(x => x.disabled = !!sq || !pq);
    $('.n-student').textContent = sq; $('.n-parents').textContent = pq;

    $('#seats-total').innerHTML = total
      ? `<b>${plural(total, 'seat')} in total.</b> Choose ${plural(total, 'seat')} next to each other in step 2.`
      : 'Add at least one ticket.';
    $('#picked').textContent = picked.length
      ? `Selected: ${picked.map(i => i.dataset.label).join(', ')} (${picked.length} of ${plural(total, 'seat')})`
      : (total ? `Choose ${plural(total, 'seat')}.` : 'Add tickets in step 1 first.');

    const ps = +f.dataset.priceStudent, pp = +f.dataset.priceParents;
    $('#breakdown').innerHTML = [[sq, 'Student', ps], [pq, 'Parents', pp]].filter(r => r[0])
      .map(([n, l, p]) => `<div><span>${l} &times; ${n}</span><b>${rp(n * p)}</b></div>`).join('')
      + (total ? '<small>+ unique transfer code on the next page</small>' : '');
    $('#total').textContent = rp(sq * ps + pq * pp);
  }

  f.addEventListener('click', e => {
    const b = e.target.closest('[data-step]');
    if (!b) return;
    const input = b.parentElement.querySelector('input');
    input.value = (parseInt(input.value) || 0) + +b.dataset.step;
    refresh();
  });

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
    if (el.name === 'seats[]' && el.checked && checked().length > total) {
      if (total === 1) checked().filter(i => i !== el).forEach(i => i.checked = false);
      else { el.checked = false; warn(); }
    }
    refresh();
  });
  f.addEventListener('input', e => { if (e.target.type === 'number') refresh(); });

  let tip;
  function warn() {
    const p = $('#picked');
    p.classList.add('warn');
    clearTimeout(tip); tip = setTimeout(() => p.classList.remove('warn'), 1500);
  }

  // jumlah kursi harus pas dengan jumlah tiket sebelum dikirim
  f.addEventListener('submit', e => {
    if (total && checked().length === total) return;
    e.preventDefault(); warn();
    (total ? $('#picked') : $('#seats-total')).scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

  // Saran nama dari daftar siswa. Nama wajib dipilih dari daftar; ID Number masuk ke input tersembunyi.
  // Siswa yang sudah dipilih di field Student lain tidak ditawarkan lagi.
  const roster = @json($roster);
  const norm = s => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const chosenElsewhere = me => new Set($$('.pick.stu input[type=hidden]').filter(h => h !== me && !h.disabled && h.value).map(h => h.value));
  f.querySelectorAll('.pick').forEach(box => {
    const input = box.querySelector('[role=combobox]'), hidden = box.querySelector('input[type=hidden]');
    const list = box.querySelector('.suggest'), info = box.querySelector('.pick-info'), infoText = info.textContent;
    const isStudent = box.classList.contains('stu');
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
      const skip = isStudent ? chosenElsewhere(hidden) : new Set();
      items = typed.length >= 2 ? roster.filter(s => !skip.has(s.id_number) && words.every(w => norm(s.name).includes(w))).slice(0, 8) : [];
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
