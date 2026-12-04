<?php

namespace App\Data;

/**
 * A user as other screens may read them. Built only from UserResource.
 * The avatar filesystem path is not part of this payload.
 */
final readonly class UserData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $hasAvatar,
    ) {}

    /**
     * @param  array{id: int, name: string, email: string, has_avatar: bool}  $payload
     */
    public static function fromResource(array $payload): self
    {
        return new self(
            id: $payload['id'],
            name: $payload['name'],
            email: $payload['email'],
            hasAvatar: $payload['has_avatar'],
        );
    }
}
