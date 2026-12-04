@extends('layouts.app', ['title' => 'Confirm password'])

@section('content')
    <div class="panel narrow">
        <h1>Confirm your password</h1>
        <p class="hint">Please confirm your password before changing security settings.</p>
        <form method="POST" action="{{ route('password.confirm.store') }}">
            @csrf
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
            <button class="primary" type="submit">Confirm</button>
        </form>
    </div>
@endsection
