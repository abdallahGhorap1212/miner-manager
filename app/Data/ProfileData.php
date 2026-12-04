<?php

namespace App\Data;

/**
 * The account screen. Built only from ProfileResource.
 */
final readonly class ProfileData
{
    /**
     * @param  list<string>  $recoveryCodes
     */
    public function __construct(
        public string $name,
        public string $email,
        public bool $hasAvatar,
        public bool $twoFactorEnabled,
        public bool $passwordConfirmed,
        public ?string $pendingTwoFactorSecret,
        public ?string $qrSvg,
        public array $recoveryCodes,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     has_avatar: bool,
     *     two_factor_enabled: bool,
     *     password_confirmed: bool,
     *     pending_two_factor_secret: string|null,
     *     qr_svg: string|null,
     *     recovery_codes: list<string>
     * }  $payload
     */
    public static function fromResource(array $payload): self
    {
        return new self(
            name: $payload['name'],
            email: $payload['email'],
            hasAvatar: $payload['has_avatar'],
            twoFactorEnabled: $payload['two_factor_enabled'],
            passwordConfirmed: $payload['password_confirmed'],
            pendingTwoFactorSecret: $payload['pending_two_factor_secret'],
            qrSvg: $payload['qr_svg'],
            recoveryCodes: $payload['recovery_codes'],
        );
    }
}
