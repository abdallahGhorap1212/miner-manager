<?php

namespace App\Services;

use App\Contracts\Repositories\UserRepository;
use App\Data\ProfileData;

final class ProfileService
{
    public function __construct(private UserRepository $users) {}

    public function present(int $userId, bool $passwordConfirmed): ProfileData
    {
        return $this->users->profile($userId, $passwordConfirmed);
    }
}
