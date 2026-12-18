<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class InudiActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->active || ! in_array($user->role, ['administrador','docente'], true)
            || ! $user->username || (int) $request->session()->get('inudi_auth_version', 0) !== (int) $user->auth_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['username' => 'Sesión finalizada. Ingrese nuevamente.']);
        }

        return $next($request);
    }
}
