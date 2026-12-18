@extends('inudi.layout')
@section('title','Cambiar contraseña')
@section('content')
<div class="heading"><div><h1>Cambiar contraseña</h1><p class="muted">Proteja el acceso a su expediente.</p></div></div>
@if(auth()->user()->must_change_password)
<div class="notice">La clave inicial es temporal. Debe cambiarla antes de continuar.</div>
@endif
<div class="card" style="max-width:570px"><form method="POST" action="{{ route('inudi.password.update') }}">@csrf
<div class="field"><label for="current_password">Clave actual</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
<div class="field"><label for="password">Nueva contraseña</label><input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>Mínimo 10 caracteres, letras y números.</small></div>
<div class="field"><label for="password_confirmation">Repetir contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
<button class="btn" type="submit">Guardar contraseña</button>
</form></div>
@endsection
