<?php

namespace App\Providers;

use App\Contracts\ImageSanitizer;
use App\Contracts\PrivateFileStore;
use App\Contracts\Repositories\MinerRepository;
use App\Contracts\Repositories\PoolChangeRepository;
use App\Contracts\Repositories\UserRepository;
use App\Repositories\EloquentMinerRepository;
use App\Repositories\EloquentPoolChangeRepository;
use App\Repositories\EloquentUserRepository;
use App\Services\AvatarImageSanitizer;
use App\Storage\LocalPrivateFileStore;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MinerRepository::class, EloquentMinerRepository::class);
        $this->app->singleton(PoolChangeRepository::class, EloquentPoolChangeRepository::class);
        $this->app->singleton(UserRepository::class, EloquentUserRepository::class);
        $this->app->singleton(ImageSanitizer::class, AvatarImageSanitizer::class);
        $this->app->singleton(PrivateFileStore::class, LocalPrivateFileStore::class);
    }
}
