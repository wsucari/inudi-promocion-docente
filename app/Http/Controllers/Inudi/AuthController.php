<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('inudi.login');
    }

    public function login(Request $request)
    {
        $username = $request->input('username', '');
        $request->merge(['username' => is_string($username) ? strtolower(trim($username)) : '']);
        $validated = $request->validate([
            'username' => ['required','string','max:40','regex:/^[a-z0-9._-]+$/'],
            'password' => ['required','string','max:128'],
        ], ['username.required' => 'Ingrese el usuario.', 'username.regex' => 'Usuario inválido.', 'password.required' => 'Ingrese la contraseña.']);

        $key = 'inudi-login:'.hash('sha256', $validated['username'].'|'.$request->ip());
        $ipKey = 'inudi-ip:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            throw ValidationException::withMessages(['username' => 'Demasiados intentos. Espere unos minutos y vuelva a intentar.']);
        }

        if (! Auth::attempt(['username' => $validated['username'], 'password' => $validated['password'], 'active' => true], false)) {
            RateLimiter::hit($key, 900);
            RateLimiter::hit($ipKey, 900);
            throw ValidationException::withMessages(['username' => 'Usuario o contraseña incorrectos.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('inudi_auth_version', (int) $request->user()->auth_version);

        return redirect()->route($request->user()->must_change_password ? 'inudi.password.edit' : 'dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('inudi.password');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'current_password' => ['required','string','max:128','current_password'],
            'password' => ['required','string','max:72','different:current_password','confirmed',Password::min(10)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.different' => 'La nueva contraseña debe ser distinta a la anterior.',
        ]);

        // Hash::make evita almacenar claves en texto plano; la versión invalida sesiones previas.
        $user->password = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->auth_version = (int) $user->auth_version + 1;
        $user->setRememberToken(null);
        $user->save();

        $request->session()->regenerate();
        $request->session()->put('inudi_auth_version', (int) $user->auth_version);
        return redirect()->route('dashboard')->with('status', 'Contraseña actualizada.');
    }

    public function dashboard(Request $request)
    {
        /* // INUDI FASE7 DASHBOARD */
        if ($request->user()->role === 'docente') {
            $dashboard = app(\App\Services\Inudi\DashboardService::class)->summarize($request->user());
            return response()->view('inudi.dashboard-integral', ['user' => $request->user(), 'dashboard' => $dashboard])->header('Cache-Control','private, no-store');
        }
        return view('inudi.dashboard', ['user' => $request->user()]);
    }
}
