<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Changing your own password: the AuthenticateSession middleware ends every session that still carries the
 * old password, so this device has to be signed in again with the new one.
 */
trait KeepsThisDeviceSignedIn
{
    /** Save the new password on the signed in user's own account. */
    protected function changeOwnPassword(Request $request, User $user, array $changes): void
    {
        // only a device that holds a working "remember me" cookie gets a new one
        $cookie = $request->cookies->get(Auth::guard('web')->getRecallerName());
        $remembered = is_string($cookie) && $user->remember_token
            && str_starts_with($cookie, $user->id.'|'.$user->remember_token.'|');

        // a new remember token ends the "remember me" cookies of other devices
        $user->forceFill(['remember_token' => Str::random(60)]);
        $user->update($changes);

        // also replaces the session id
        Auth::login($user, $remembered);
    }
}
