<?php

namespace App\Contracts\Repositories;

use App\Data\ProfileData;
use App\Data\UserData;

interface UserRepository
{
    public function find(int $id): UserData;

    public function profile(int $id, bool $passwordConfirmed): ProfileData;

    public function storedAvatarPath(int $id): ?string;

    /**
     * Saves the new avatar path and returns the previous one, so the file can be deleted.
     */
    public function replaceAvatarPath(int $id, string $path): ?string;
}
