@extends('inudi.layout')
@section('title',$user->exists ? 'Editar docente' : 'Registrar docente')
@section('content')
<div class="heading"><div><h1>{{ $user->exists ? 'Editar docente' : 'Registrar docente' }}</h1><p class="muted">Datos de acceso a la cuenta individual.</p></div><a class="btn soft" href="{{ route('inudi.users.index') }}">Volver</a></div>
<div class="card" style="max-width:720px">
<form method="POST" action="{{ $user->exists ? route('inudi.users.update',$user) : route('inudi.users.store') }}">
@csrf @if($user->exists) @method('PATCH') @endif
<div class="field"><label for="name">Nombres y apellidos</label><input id="name" name="name" value="{{ old('name',$user->name) }}" maxlength="160" required></div>
<div class="field"><label for="username">Usuario</label><input id="username" name="username" value="{{ old('username',$user->username) }}" minlength="3" maxlength="40" required autocomplete="off"><small>Letras, números, punto, guion o guion bajo.</small></div>
<div class="field"><label for="email">Correo electrónico (opcional)</label><input id="email" name="email" type="email" value="{{ old('email',str_ends_with((string)$user->email,'@inudi.invalid') ? '' : $user->email) }}"><small>No se enviarán correos en esta fase.</small></div>
@if(!$user->exists)
<div class="field"><label for="password">Contraseña temporal</label><input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>Al menos 10 caracteres, letras y números. El docente la cambiará al ingresar.</small></div>
<div class="field"><label for="password_confirmation">Repetir contraseña</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
@endif
<button class="btn" type="submit">Guardar</button>
</form>
</div>
@if($user->exists)
<div class="card" style="max-width:720px"><h2>Restablecer contraseña temporal</h2><p class="muted">Invalida las sesiones previas y obliga a cambiar la nueva contraseña.</p>
<form method="POST" action="{{ route('inudi.users.reset',$user) }}">@csrf @method('PATCH')
<div class="field"><label for="reset_password">Nueva contraseña temporal</label><input type="password" id="reset_password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
<div class="field"><label for="reset_password_confirmation">Repetir contraseña</label><input type="password" id="reset_password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
<button class="btn danger" type="submit">Restablecer</button>
</form></div>
@endif
@endsection
