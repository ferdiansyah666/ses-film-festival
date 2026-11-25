@extends('admin.layout')
@section('title', 'Login')
@section('content')
<div class="login">
  <img class="logo" src="/img/ses-logo-white.webp" alt="Surabaya European School" width="85" height="56">
  <div class="card">
    <h1>Admin SFF</h1>
    <p class="sub">SES Short Film Festival</p>
    <form method="POST" action="{{ route('admin.login.post') }}">
      @csrf
      <label>Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      @error('email')<p class="err" style="margin-bottom:12px">{{ $message }}</p>@enderror
      <button class="btn block" type="submit">Log in</button>
    </form>
  </div>
</div>
@endsection
