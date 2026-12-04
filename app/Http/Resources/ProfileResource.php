<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Fortify\Fortify;

/**
 * Account screen. The raw two_factor_secret and two_factor_recovery_codes
 * columns are never keys in this payload. A pending setup key and recovery
 * codes are added only after the password has been confirmed.
 */
class ProfileResource extends JsonResource
{
    public function __construct(User $user, private bool $passwordConfirmed)
    {
        parent::__construct($user);
    }

    /**
     * @return array{
     *     name: string,
     *     email: string,
     *     has_avatar: bool,
     *     two_factor_enabled: bool,
     *     password_confirmed: bool,
     *     pending_two_factor_secret: string|null,
     *     qr_svg: string|null,
     *     recovery_codes: list<string>
     * }
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $twoFactorEnabled = $user->hasEnabledTwoFactorAuthentication();
        $revealPending = $this->passwordConfirmed && $user->two_factor_secret !== null && ! $twoFactorEnabled;
        $pendingSecret = $revealPending
            ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret)
            : null;

        return [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'has_avatar' => $user->avatar_path !== null,
            'two_factor_enabled' => $twoFactorEnabled,
            'password_confirmed' => $this->passwordConfirmed,
            'pending_two_factor_secret' => is_string($pendingSecret) ? $pendingSecret : null,
            'qr_svg' => $revealPending ? $user->twoFactorQrCodeSvg() : null,
            'recovery_codes' => $this->passwordConfirmed && $twoFactorEnabled
                ? array_values($user->recoveryCodes())
                : [],
        ];
    }
}
