<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Lode' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:500,560|outfit:400,500,600|ibm-plex-mono:400,500" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="shell">
    <aside class="rail">
        <a class="brand" href="{{ route('miners.index') }}"><strong>Lode</strong><span>Stratum desk</span></a>
        @auth
            <nav>
                <a href="{{ route('miners.index') }}" @class(['is-current' => request()->routeIs('miners.*')])>Fleet</a>
                <a href="{{ route('profile.show') }}" @class(['is-current' => request()->routeIs('profile.*')])>Account</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout" type="submit">Log out</button>
            </form>
        @else
            <nav>
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}">Register</a>
            </nav>
        @endauth
    </aside>
    <div class="stage">
        <div class="stage-inner">
            @include('partials.alerts')
            @yield('content')
        </div>
    </div>
</div>
@auth
    <nav class="dock" aria-label="Sections">
        <a href="{{ route('miners.index') }}" @class(['is-current' => request()->routeIs('miners.*')])>Fleet</a>
        <a href="{{ route('profile.show') }}" @class(['is-current' => request()->routeIs('profile.*')])>Account</a>
    </nav>
@endauth
</body>
</html>
