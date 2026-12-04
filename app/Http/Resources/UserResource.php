<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public user fields. Password, remember token, two-factor ciphertext,
 * recovery-code ciphertext, and the avatar filesystem path are not included.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, email: string, has_avatar: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'email' => (string) $this->email,
            'has_avatar' => $this->avatar_path !== null,
        ];
    }
}
