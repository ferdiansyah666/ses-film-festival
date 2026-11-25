@extends('admin.layout')
@section('title', 'Order')
@section('content')
@php use App\Support\Booking; use App\Http\Controllers\AdminController; @endphp

<form class="filters" method="GET">
  <label>Cari
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode, nama, email, WA, ID Number, nominal">
  </label>
  <label>Status
    <select name="status">
      <option value="">Semua</option>
      @foreach (AdminController::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
  </label>
  <label>Jenis
    <select name="type">
      <option value="">Semua</option>
      <option value="STUDENT" @selected(request('type') === 'STUDENT')>Student</option>
      <option value="PARENTS" @selected(request('type') === 'PARENTS')>Parents</option>
    </select>
  </label>
  <button class="btn" type="submit">@include('admin.icon', ['n' => 'search'])Terapkan</button>
  <a class="btn line" href="{{ route('admin.orders.export', request()->query()) }}">@include('admin.icon', ['n' => 'download'])Export CSV</a>
</form>

<div class="card tablewrap">
  <table>
    <thead><tr><th>Kode</th><th>Status</th><th>Nama</th><th class="hm">Siswa / anak</th><th class="hs">Studio &middot; kursi</th><th class="num hs">Nominal</th><th class="hm">Dibuat</th><th class="num">Aksi</th></tr></thead>
    <tbody>
      @forelse ($orders as $o)
        <tr>
          <td><a href="{{ route('admin.orders.show', $o->id) }}"><b>{{ $o->booking_code }}</b></a></td>
          <td><span class="badge b-{{ strtolower($o->status) }}">{{ AdminController::STATUS[$o->status] ?? $o->status }}</span></td>
          <td>{{ $o->buyer_name }}<div class="muted small">{{ $o->buyer_phone }}</div></td>
          <td class="hm">{{ $o->student_name }}<div class="muted small">{{ $o->ticket_type === 'STUDENT' ? 'ID Number '.$o->id_number : 'Parents' }}{{ $o->class_name ? ' · '.$o->class_name : '' }}</div></td>
          <td class="hs">{{ $o->studio }}<div class="muted small">{{ $o->seats }}</div></td>
          <td class="num hs">{{ Booking::rupiah($o->total_amount) }}</td>
          <td class="muted small hm">{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('d M H:i') }}</td>
          <td>
            <div class="rowact">
              <a class="ib" data-tip="Detail" aria-label="Detail" href="{{ route('admin.orders.show', $o->id) }}">@include('admin.icon', ['n' => 'eye'])</a>
              @if ($o->status === 'WAITING_VERIFY')
                <form method="POST" action="{{ route('admin.orders.approve', $o->id) }}" onsubmit="return confirm('Setujui pembayaran {{ $o->booking_code }}?')">
                  @csrf<button class="ib ok" type="submit" data-tip="Setujui" aria-label="Setujui">@include('admin.icon', ['n' => 'check'])</button>
                </form>
              @endif
              @if (in_array($o->status, ['PENDING', 'WAITING_VERIFY', 'PAID'], true))
                <form method="POST" action="{{ route('admin.orders.cancel', $o->id) }}" onsubmit="return confirm('Batalkan order {{ $o->booking_code }}? Kursi dan ID Number akan dilepas.')">
                  @csrf<button class="ib bad" type="submit" data-tip="Batalkan" aria-label="Batalkan">@include('admin.icon', ['n' => 'x'])</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="muted">Belum ada order.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@if ($orders->hasPages())
  <div class="pager">
    @foreach ($orders->getUrlRange(1, $orders->lastPage()) as $page => $url)
      <a href="{{ $url }}" @class(['on' => $page === $orders->currentPage()])>{{ $page }}</a>
    @endforeach
  </div>
@endif
<p class="muted small" style="margin-top:12px">{{ $orders->total() }} order</p>
@endsection
