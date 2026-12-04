@extends('layouts.guest', ['title' => 'Two-factor authentication'])

@section('content')
    <h2>Two-factor authentication</h2>
    <p class="hint">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <label for="code">Authentication code</label>
        <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>

        <label for="recovery_code">Or a recovery code</label>
        <input id="recovery_code" type="text" name="recovery_code" autocomplete="off">

        <button class="primary" type="submit">Continue</button>
    </form>
@endsection
