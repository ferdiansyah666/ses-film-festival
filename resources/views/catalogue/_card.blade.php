<div class="film">
  <a href="{{ route('catalogue.show', $f['slug']) }}">
    <div class="poster">
      @if (! empty($f['poster']))<img src="{{ $f['poster'] }}" alt="" width="600" height="900" loading="lazy">@endif
    </div>
    <h3>{{ $f['title'] }}</h3>
    <small>{{ $f['duration'] }} &middot; {{ $f['class'] }}</small>
  </a>
</div>
