<?php

namespace App\Repositories;

use App\Contracts\Repositories\UserRepository;
use App\Data\ProfileData;
use App\Data\UserData;
use App\Http\Resources\ProfileResource;
use App\Http\Resources\UserResource;
use App\Models\User;

final class EloquentUserRepository implements UserRepository
{
    public function find(int $id): UserData
    {
        return UserData::fromResource(UserResource::make($this->user($id))->resolve());
    }

    public function profile(int $id, bool $passwordConfirmed): ProfileData
    {
        return ProfileData::fromResource(
            (new ProfileResource($this->user($id), $passwordConfirmed))->resolve(),
        );
    }

    public function storedAvatarPath(int $id): ?string
    {
        return $this->user($id)->avatar_path;
    }

    public function replaceAvatarPath(int $id, string $path): ?string
    {
        $user = $this->user($id);
        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        return $previous;
    }

    private function user(int $id): User
    {
        return User::query()->findOrFail($id);
    }
}
