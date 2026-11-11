<div class="film">
  <a href="{{ route('catalogue.show', $f['slug']) }}">
    <div class="poster">{{ $f['title'] }}</div>
    <h3>{{ $f['title'] }}</h3>
    <small>{{ $f['duration'] }} &middot; {{ $f['class'] }}</small>
  </a>
</div>
