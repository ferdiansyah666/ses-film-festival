@extends('admin.layout')
@section('title', 'Login')
@section('content')
<div class="login">
  <div class="card">
    <h1>Admin SFF</h1>
    <form method="POST" action="{{ route('admin.login.post') }}">
      @csrf
      <label>Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      @error('email')<p class="err" style="margin-bottom:12px">{{ $message }}</p>@enderror
      <button class="btn block" type="submit">Masuk</button>
    </form>
  </div>
</div>
@endsection
