@extends('inudi.layout')
@section('title','Ingresar | INUDI Promoción Docente')
@section('content')
<h1>Iniciar sesión</h1><p class="muted">Acceda a su cuenta privada de promoción docente.</p>
<form method="POST" action="{{ route('inudi.login.submit') }}">@csrf
<div class="field"><label for="username">Usuario</label><input name="username" id="username" value="{{ old('username') }}" maxlength="40" autocomplete="username" required autofocus></div>
<div class="field"><label for="password">PIN o contraseña</label><input name="password" id="password" type="password" maxlength="128" autocomplete="current-password" required></div>
<button type="submit" class="btn full">Ingresar</button>
</form>
@endsection
