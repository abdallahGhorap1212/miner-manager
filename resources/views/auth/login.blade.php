@extends('layouts.guest', ['title' => 'Log in'])

@section('content')
    <h2>Log in</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">

        <label class="check"><input type="checkbox" name="remember"> Remember me</label>

        <button class="primary" type="submit">Log in</button>
    </form>
    <p class="hint"><a href="{{ route('password.request') }}">Forgot password?</a></p>
    <p class="hint">No account? <a href="{{ route('register') }}">Register</a></p>
@endsection
