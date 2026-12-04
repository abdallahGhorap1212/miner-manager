<?php

namespace App\Http\Controllers;

use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profile page: profile picture and two-factor authentication settings.
 */
class ProfileController extends Controller
{
    public function __construct(private ProfileService $profiles) {}

    public function show(Request $request): View
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
        $passwordConfirmed = (time() - $confirmedAt) < (int) config('auth.password_timeout');

        return view('profile.show', [
            'profile' => $this->profiles->present((int) $request->user()->id, $passwordConfirmed),
        ]);
    }
}
