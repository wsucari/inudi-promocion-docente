<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class InudiCreateUser extends Command
{
    protected $signature = 'inudi:usuario {--rol=docente : administrador o docente} {--pin-inicial : Permitir PIN de seis dígitos exclusivamente para docente, de un solo uso}';
    protected $description = 'Crear una cuenta INUDI sin incorporar contraseñas al código fuente';

    public function handle(): int
    {
        $role = $this->option('rol');
        if (! in_array($role, ['administrador','docente'], true) || ($this->option('pin-inicial') && $role !== 'docente')) {
            $this->error('Rol inválido o PIN no permitido para administrador.');
            return self::FAILURE;
        }
        $name = trim((string) $this->ask('Nombres y apellidos'));
        $username = strtolower(trim((string) $this->ask('Nombre de usuario')));
        $email = strtolower(trim((string) $this->ask('Correo electrónico (opcional; Enter para identificador local)')));
        $email = $email ?: $username.'@inudi.invalid';
        $password = (string) $this->secret($this->option('pin-inicial') ? 'PIN temporal (6 dígitos, incluya ceros)' : 'Contraseña temporal (mín. 10 caracteres, letras y números)');
        $confirmation = (string) $this->secret('Repita la clave temporal');
        $rules = $this->option('pin-inicial') ? ['required','regex:/^\d{6}$/','confirmed'] : ['required','max:72','confirmed',Password::min(10)->letters()->numbers()];
        $validator = Validator::make(compact('name','username','email','password') + ['password_confirmation'=>$confirmation], [
            'name' => ['required','string','max:160'],
            'username' => ['required','min:3','max:40','regex:/^[a-z0-9._-]+$/','unique:users,username'],
            'email' => ['required','email:rfc','max:255','unique:users,email'],
            'password' => $rules,
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) $this->error($error);
            return self::FAILURE;
        }

        $user = new User();
        $user->name = $name;
        $user->username = $username;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = $role;
        $user->active = true;
        $user->must_change_password = true;
        $user->auth_version = 1;
        $user->save();
        $this->info("Cuenta '{$username}' creada. Cambio obligatorio en el primer acceso.");
        return self::SUCCESS;
    }
}
