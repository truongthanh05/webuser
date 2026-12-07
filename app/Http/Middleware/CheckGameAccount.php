<?php

namespace App\Http\Middleware;

use App\Services\GameAccounts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckGameAccount
{
    public function handle(Request $request, Closure $next)
    {
        view()->share('gameProfile', null);
        try { $user = Auth::user(); }
        catch (\Illuminate\Database\QueryException) {
            // Even a stale logged-in cookie must not prevent reading public articles when DB is down.
            $request->session()->forget(Auth::guard()->getName());
            Auth::guard()->forgetUser();
            $user = null;
        }
        if ($user) {
            $valid = !$user->ban && hash_equals($user->passwordStamp(), (string) $request->session()->get('account_password_stamp', ''));
            if (!$valid) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            } else {
                $profile = app(GameAccounts::class)->profile($user);
                $request->attributes->set('game_profile', $profile);
                view()->share('gameProfile', $profile);
            }
        }
        return $next($request);
    }
}
