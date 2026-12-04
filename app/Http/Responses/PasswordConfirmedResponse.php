<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    /**
     * Send the user back to the profile page.
     *
     * Fortify's default response redirects to the URL that asked for confirmation.
     * Enabling two-factor authentication is a POST, so that redirect would be a GET
     * to a POST-only route. The profile page is where the user continues.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return redirect()->route('profile.show');
    }
}
