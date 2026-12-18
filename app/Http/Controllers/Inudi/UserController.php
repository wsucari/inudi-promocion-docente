<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q', '');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $users = User::query()->whereNotNull('username')
            ->when($q !== '', fn ($query) => $query->where(fn ($nested) => $nested->where('name', 'like', '%'.$q.'%')->orWhere('username','like','%'.$q.'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('inudi.users', compact('users','q'));
    }

    public function create()
    {
        return view('inudi.user-form', ['user' => new User()]);
    }

    public function store(Request $request)
    {
        $v = $this->validateFields($request);
        $user = new User();
        $user->name = $v['name'];
        $user->username = $v['username'];
        $user->email = $v['email'] ?: $v['username'].'@inudi.invalid';
        $user->password = Hash::make($v['password']);
        $user->role = 'docente'; // Administradores: solo por consola.
        $user->active = true;
        $user->must_change_password = true;
        $user->auth_version = 1;
        $user->save();

        return redirect()->route('inudi.users.index')->with('status', 'Docente registrado. Debe cambiar la contraseña en su primer ingreso.');
    }

    public function edit(User $user)
    {
        $this->onlyTeacher($user);
        return view('inudi.user-form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->onlyTeacher($user);
        $v = $this->validateFields($request, $user);
        if ($user->username !== $v['username']) {
            $user->auth_version = (int) $user->auth_version + 1;
        }
        $user->name = $v['name'];
        $user->username = $v['username'];
        $user->email = $v['email'] ?: $v['username'].'@inudi.invalid';
        $user->save();

        return redirect()->route('inudi.users.index')->with('status', 'Datos actualizados.');
    }

    public function status(Request $request, User $user)
    {
        $this->onlyTeacher($user);
        $request->validate(['active' => ['required','boolean']]);
        $user->active = $request->boolean('active');
        $user->auth_version = (int) $user->auth_version + 1;
        $user->setRememberToken(null);
        $user->save();

        return back()->with('status', $user->active ? 'Cuenta activada.' : 'Cuenta desactivada y sesiones invalidadas.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->onlyTeacher($user);
        $v = $request->validate([
            'password' => ['required','string','max:72','confirmed',Password::min(10)->letters()->numbers()],
        ], ['password.confirmed' => 'Las contraseñas no coinciden.']);

        $user->password = Hash::make($v['password']);
        $user->must_change_password = true;
        $user->auth_version = (int) $user->auth_version + 1;
        $user->setRememberToken(null);
        $user->save();

        return back()->with('status', 'Contraseña temporal restablecida. El docente deberá cambiarla.');
    }

    private function onlyTeacher(User $user): void
    {
        abort_unless($user->role === 'docente' && $user->username, 403);
    }

    private function validateFields(Request $request, ?User $editing = null): array
    {
        $username = $request->input('username', '');
        $email = $request->input('email', '');
        $username = is_string($username) ? strtolower(trim($username)) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $request->merge(['username' => $username, 'email' => $email !== '' ? $email : $username.'@inudi.invalid']);
        $uniqueUser = Rule::unique('users','username');
        $uniqueEmail = Rule::unique('users','email');
        if ($editing) {
            $uniqueUser->ignore($editing->id);
            $uniqueEmail->ignore($editing->id);
        }
        $rules = [
            'name' => ['required','string','max:160'],
            'username' => ['required','string','min:3','max:40','regex:/^[a-z0-9._-]+$/',$uniqueUser],
            'email' => ['required','email:rfc','max:255',$uniqueEmail],
        ];
        if (! $editing) {
            $rules['password'] = ['required','string','max:72','confirmed',Password::min(10)->letters()->numbers()];
        }
        return $request->validate($rules, ['username.unique' => 'El usuario ya existe.', 'email.unique' => 'El correo ya está registrado.', 'username.regex' => 'Use letras, números, punto, guion o guion bajo.', 'password.confirmed' => 'Las contraseñas no coinciden.']);
    }
}
