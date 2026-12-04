<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidImageException;
use App\Http\Requests\UpdateAvatarRequest;
use App\Services\AvatarStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Profile picture upload.
 *
 * 1. UpdateAvatarRequest checks the real content type (finfo), size and dimensions.
 * 2. AvatarStorageService re-encodes the pixels and stores a new WebP on the private disk.
 * 3. The client file name is never used, and the file is served only through show().
 */
class AvatarController extends Controller
{
    public function __construct(private AvatarStorageService $avatars) {}

    public function update(UpdateAvatarRequest $request): RedirectResponse
    {
        $upload = $request->file('avatar');

        if (! $upload instanceof UploadedFile) {
            return back()->withErrors(['avatar' => 'The avatar field is required.']);
        }

        try {
            $this->avatars->replace((int) $request->user()->id, $upload);
        } catch (InvalidImageException $exception) {
            return back()->withErrors(['avatar' => $exception->getMessage()]);
        }

        return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
    }

    public function show(Request $request): StreamedResponse
    {
        return $this->avatars->responseFor((int) $request->user()->id);
    }
}
