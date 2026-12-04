@extends('layouts.guest', ['title' => 'Register'])

@section('content')
    <h2>Create an account</h2>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8">
        <p class="hint">At least 8 characters.</p>

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <button class="primary" type="submit">Register</button>
    </form>
    <p class="hint">Already registered? <a href="{{ route('login') }}">Log in</a></p>
@endsection
