@extends('layouts.guest', ['title' => 'Forgot password'])

@section('content')
    <h2>Forgot password</h2>
    <p class="hint">Enter your email and we will send a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <button class="primary" type="submit">Email reset link</button>
    </form>
    <p class="hint"><a href="{{ route('login') }}">Back to log in</a></p>
@endsection
