<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforcePasswordChange
{
    /**
     * Redirect users with force_password_change=true to change their temporary password
     * before accessing the rest of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && (bool) (Auth::user()->force_password_change ?? false)) {
            $allowedRoutes = [
                'my_account',
                'my_account.update',
                'my_account.change_pass',
                'logout',
                'set_locale',
                'pwa.manifest',
                'pwa.sw',
                'pwa.offline',
            ];

            if (!$request->routeIs($allowedRoutes)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => __('You must change your temporary password before continuing.'),
                        'redirect' => route('my_account'),
                    ], 403);
                }

                return redirect()->route('my_account')
                    ->with('flash_warning', __('Security Notice: You signed in with a temporary password. Please set a new password below before continuing.'));
            }
        }

        return $next($request);
    }
}
