@php
    $statusMessages = [
        'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app, then enter a code to confirm.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is now on. Save your recovery codes.',
        'two-factor-authentication-disabled' => 'Two-factor authentication is off.',
        'recovery-codes-generated' => 'New recovery codes were generated.',
    ];
    $visibleErrors = collect(['default', 'confirmTwoFactorAuthentication'])
        ->flatMap(fn (string $bag): array => $errors->getBag($bag)->all());
@endphp
@if (session('status'))
    <div class="status">{{ $statusMessages[session('status')] ?? session('status') }}</div>
@endif
@if ($visibleErrors->isNotEmpty())
    <div class="errors">
        <ul>
            @foreach ($visibleErrors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
