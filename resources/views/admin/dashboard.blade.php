@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
@php
  use App\Support\Booking;
  use App\Http\Controllers\AdminController;

  // grafik batang: kursi dipesan per hari
  $max = max(1, max(array_column($days, 'q')));
  $top = ceil($max / 4) * 4 ?: 4; // sumbu Y kelipatan 4 supaya garis bantu bulat
  $bw = 640 / count($days);

  // donut status order
  $colors = ['WAITING_VERIFY' => '#f2b35e', 'PENDING' => '#7FA6FF', 'PAID' => '#5fd18d', 'EXPIRED' => '#6b7090', 'CANCELLED' => '#ff7d70'];
  $totalOrders = (int) collect($counts)->sum();
  $acc = 0;
@endphp

<div class="grid g4">
  <a class="card stat" href="{{ route('admin.orders', ['status' => 'WAITING_VERIFY']) }}">
    <div><small>Perlu verifikasi</small><b>{{ $counts['WAITING_VERIFY'] ?? 0 }}</b></div><span class="chip c-warn">@include('admin.icon', ['n' => 'inbox'])</span>
  </a>
  <a class="card stat" href="{{ route('admin.orders', ['status' => 'PENDING']) }}">
    <div><small>Menunggu bayar</small><b>{{ $counts['PENDING'] ?? 0 }}</b></div><span class="chip c-blue">@include('admin.icon', ['n' => 'clock'])</span>
  </a>
  <a class="card stat" href="{{ route('admin.orders', ['status' => 'PAID']) }}">
    <div><small>Order lunas</small><b>{{ $counts['PAID'] ?? 0 }}</b></div><span class="chip c-ok">@include('admin.icon', ['n' => 'done'])</span>
  </a>
  <div class="card stat">
    <div><small>Pemasukan</small><b>{{ Booking::rupiah($revenue) }}</b></div><span class="chip c-acc">@include('admin.icon', ['n' => 'wallet'])</span>
  </div>
</div>

<div class="grid g21">
  <div class="card">
    <h2>Kursi dipesan per hari <span class="muted small">&middot; 14 hari terakhir</span></h2>
    <svg class="chart" viewBox="0 0 640 210" role="img" aria-label="Grafik kursi dipesan per hari">
      @foreach ([0, 1, 2, 3, 4] as $g)
        @php $y = 170 - $g * 37.5; @endphp
        <line class="gl" x1="28" x2="640" y1="{{ $y }}" y2="{{ $y }}"/>
        <text x="20" y="{{ $y + 4 }}" text-anchor="end">{{ $top / 4 * $g }}</text>
      @endforeach
      @foreach ($days as $i => $d)
        @php $h = $d['q'] / $top * 150; $x = 28 + $i * (612 / count($days)); $w = 612 / count($days) - 10; @endphp
        <rect class="bar-r" x="{{ $x + 5 }}" y="{{ 170 - $h }}" width="{{ $w }}" height="{{ max($h, $d['q'] ? 2 : 0) }}" rx="4"/>
        @if ($d['q'])<text class="val" x="{{ $x + 5 + $w / 2 }}" y="{{ 166 - $h }}" text-anchor="middle">{{ $d['q'] }}</text>@endif
        <text x="{{ $x + 5 + $w / 2 }}" y="190" text-anchor="middle">{{ $d['label'] }}</text>
      @endforeach
    </svg>
  </div>

  <div class="card">
    <h2>Status order</h2>
    <div class="donutwrap">
      <svg class="donut" viewBox="0 0 42 42" role="img" aria-label="Komposisi status order">
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="5"/>
        @if ($totalOrders)
          @foreach ($colors as $st => $col)
            @php $n = (int) ($counts[$st] ?? 0); $pct = $n / $totalOrders * 100; @endphp
            @if ($n)
              <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $col }}" stroke-width="5"
                      stroke-dasharray="{{ $pct }} {{ 100 - $pct }}" stroke-dashoffset="{{ 25 - $acc }}"/>
              @php $acc += $pct; @endphp
            @endif
          @endforeach
        @endif
        <text x="21" y="22.5" font-size="8" font-weight="800" fill="#fff">{{ $totalOrders }}</text>
        <text x="21" y="28" font-size="3.4" fill="#B0B6D8">order</text>
      </svg>
      <div class="dlegend">
        @foreach ($colors as $st => $col)
          <div><i style="background:{{ $col }}"></i>{{ AdminController::STATUS[$st] }}<b>{{ $counts[$st] ?? 0 }}</b></div>
        @endforeach
      </div>
    </div>
  </div>
</div>

<div class="grid g3">
  @foreach ($studios as $s)
    @php
      $sold = (int) $s->sold; $held = (int) $s->held; $free = $s->total - $s->blocked - $sold - $held;
      $pc = fn ($n) => round($n / max(1, $s->total) * 100, 2);
    @endphp
    <div class="card">
      <div class="row"><h2 style="margin:0">{{ $s->name }}</h2><span class="muted small">mulai {{ $s->starts_at }}</span></div>
      <div class="big" style="margin-top:8px">{{ $sold }}<span class="muted small" style="font-weight:400"> / {{ $s->total }} kursi terjual</span></div>
      <div class="prog">
        <span style="width:{{ $pc($sold) }}%;background:var(--ok)"></span>
        <span style="width:{{ $pc($held) }}%;background:#f2b35e"></span>
        <span style="width:{{ $pc($s->blocked) }}%;background:#5d6280"></span>
      </div>
      <div class="pl">
        <span><i style="background:var(--ok)"></i>Terjual {{ $sold }}</span>
        <span><i style="background:#f2b35e"></i>Ditahan {{ $held }}</span>
        <span><i style="background:#5d6280"></i>Ditutup {{ $s->blocked }}</span>
        <span><i style="background:rgba(255,255,255,.12)"></i>Kosong {{ $free }}</span>
      </div>
      <p class="muted small" style="margin-top:10px">Sudah check-in: <b>{{ (int) $s->checked_in }}</b></p>
    </div>
  @endforeach

  @php
    $stu = (int) ($types['STUDENT'] ?? 0); $par = (int) ($types['PARENTS'] ?? 0); $all = max(1, $stu + $par);
  @endphp
  <div class="card">
    <h2>Jenis tiket <span class="muted small">&middot; order aktif</span></h2>
    <div class="row"><span>Student</span><b>{{ $stu }}</b></div>
    <div class="prog"><span style="width:{{ $stu / $all * 100 }}%;background:var(--accent)"></span></div>
    <div class="row"><span>Parents</span><b>{{ $par }}</b></div>
    <div class="prog"><span style="width:{{ $par / $all * 100 }}%;background:#F2AB75"></span></div>
    <p class="muted small">Total {{ $stu + $par }} kursi di order yang masih hidup.</p>
  </div>
</div>

<div class="card tablewrap">
  <h2>Antrean verifikasi</h2>
  @if ($queue)
    <table>
      <thead><tr><th>Kode</th><th>Nama</th><th class="hm">Tiket</th><th class="hs">Studio</th><th class="num">Nominal</th><th class="hm">Upload</th><th></th></tr></thead>
      <tbody>
        @foreach ($queue as $o)
          <tr>
            <td><b>{{ $o->booking_code }}</b></td>
            <td>{{ $o->buyer_name }}</td>
            <td class="hm">{{ $o->ticket_type === 'STUDENT' ? 'Student' : 'Parents' }} &times; {{ $o->qty }}</td>
            <td class="hs">{{ $o->studio }}</td>
            <td class="num">{{ Booking::rupiah($o->total_amount) }}</td>
            <td class="muted hm">{{ \Illuminate\Support\Carbon::parse($o->proof_uploaded_at)->diffForHumans() }}</td>
            <td>
              <div class="rowact">
                <a class="ib" data-tip="Periksa" aria-label="Periksa" href="{{ route('admin.orders.show', $o->id) }}">@include('admin.icon', ['n' => 'eye'])</a>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <p class="muted" style="padding:0 20px 20px">Tidak ada bukti transfer yang menunggu.</p>
  @endif
</div>
@endsection
