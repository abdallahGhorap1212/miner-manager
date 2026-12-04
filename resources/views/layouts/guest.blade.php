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
<div class="split">
    <section class="pitch">
        <a class="brand" href="{{ url('/') }}"><strong>Lode</strong><span>Stratum desk</span></a>
        <div class="pitch-copy">
            <h1>The yard, on one desk.</h1>
            <p>Name each rig, point it at a stratum pool, and keep a record of every pool change: who moved it, when, and from which address.</p>
        </div>
        <p class="pitch-note">@yield('pitch-note', 'A private desk for your own machines.')</p>
    </section>
    <section class="sheet">
        <div class="panel">
            @include('partials.alerts')
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>
