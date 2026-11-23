{{-- Kepala halaman dalam. $flip = cermin posisi hiasan biar tiap halaman tidak identik. --}}
<section class="pagehead stars {{ ($flip ?? false) ? 'flip' : '' }}">
  <div class="ph-deco">
    <i class="fs f1"></i><i class="fs blue f2"></i><i class="orb o1"></i><i class="orb o2"></i><i class="orb o3"></i>
  </div>
  <div class="wrap">
    <div class="eyebrow">{{ $eyebrow ?? 'SES Short Film Festival' }}</div>
    <h1 class="outline">{{ $title }}</h1>
    @isset($sub)<p>{{ $sub }}</p>@endisset
  </div>
</section>
