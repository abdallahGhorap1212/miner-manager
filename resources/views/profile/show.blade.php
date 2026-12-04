@extends('layouts.app', ['title' => 'Account'])

@section('content')
    <div class="page-head">
        <div>
            <h1>Account</h1>
            <p class="lede">{{ $profile->name }} · {{ $profile->email }}</p>
        </div>
    </div>

    <div class="account">
        <section class="panel">
            <div class="profile-row">
                @if ($profile->hasAvatar)
                    <img class="portrait" src="{{ route('profile.avatar.show') }}" alt="Profile picture of {{ $profile->name }}">
                @else
                    <div class="portrait is-empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</div>
                @endif
                <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="avatar">Profile picture</label>
                    <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                    <p class="hint">JPEG, PNG, or WebP, up to 2 MB. The file is decoded and saved again as a new WebP outside the web root, so a script renamed to look like a picture cannot run.</p>
                    <button class="primary" type="submit">Upload picture</button>
                </form>
            </div>
        </section>

        <section class="panel">
            <h2>Two-factor authentication</h2>

            @if ($profile->twoFactorEnabled)
                <p>On. Sign-in asks for a code from your authenticator app.</p>
                @if ($profile->passwordConfirmed)
                    <h3>Recovery codes</h3>
                    <p class="hint">Store these somewhere safe. Each code works once.</p>
                    <ul class="recovery">
                        @foreach ($profile->recoveryCodes as $code)
                            <li>{{ $code }}</li>
                        @endforeach
                    </ul>
                    <div class="actions">
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <button class="quiet" type="submit">Regenerate codes</button>
                        </form>
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <button class="danger" type="submit">Turn off</button>
                        </form>
                    </div>
                @else
                    <p><a href="{{ route('password.confirm') }}">Confirm your password</a> to view recovery codes or turn this off.</p>
                @endif
            @elseif ($profile->pendingTwoFactorSecret)
                <p>Scan this QR code with your authenticator app, then enter a code to finish setup.</p>
                {{-- The SVG is generated from the TOTP secret. It is not user-supplied HTML. --}}
                <div class="qr">{!! $profile->qrSvg !!}</div>
                <p>Or enter this key manually: <code>{{ $profile->pendingTwoFactorSecret }}</code></p>
                <form method="POST" action="{{ route('two-factor.confirm') }}">
                    @csrf
                    <label for="code">Authentication code</label>
                    <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus>
                    <button class="primary" type="submit">Confirm code</button>
                </form>
            @elseif ($profile->passwordConfirmed)
                <p class="hint">Add a second step at sign-in with an authenticator app (TOTP).</p>
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button class="primary" type="submit">Enable two-factor authentication</button>
                </form>
            @else
                <p>Confirm your password before changing two-factor authentication.</p>
                <a class="button" href="{{ route('password.confirm') }}">Confirm password</a>
            @endif
        </section>
    </div>
@endsection
