<?php

namespace App\Services;

use App\Contracts\ImageSanitizer;
use App\Contracts\PrivateFileStore;
use App\Contracts\Repositories\UserRepository;
use App\ValueObjects\AvatarPath;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores a re-encoded avatar on the private disk and serves that file back
 * to its owner. The client filename is never used.
 */
final class AvatarStorageService
{
    public function __construct(
        private ImageSanitizer $sanitizer,
        private UserRepository $users,
        private PrivateFileStore $files,
    ) {}

    public function replace(int $userId, UploadedFile $upload): void
    {
        $imageBytes = $this->sanitizer->sanitize($upload);
        $newPath = AvatarPath::generate();

        $this->files->put($newPath->value, $imageBytes);

        $oldPath = $this->users->replaceAvatarPath($userId, $newPath->value);

        if ($oldPath !== null) {
            $this->files->delete($oldPath);
        }
    }

    public function responseFor(int $userId): StreamedResponse
    {
        $path = $this->users->storedAvatarPath($userId);

        abort_if($path === null || ! $this->files->exists($path), 404);

        return $this->files->response($path, 'avatar.webp', [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
