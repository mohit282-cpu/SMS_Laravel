<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Reset the given user's password without auto-logging in deactivated accounts.
     */
    protected function resetPassword($user, $password)
    {
        $user->password = \Illuminate\Support\Facades\Hash::make($password);
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();

        event(new \Illuminate\Auth\Events\PasswordReset($user));

        if (!isset($user->is_active) || $user->is_active) {
            $this->guard()->login($user);
        }
    }
}
