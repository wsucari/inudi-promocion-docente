@extends('inudi.layout')
@section('title','Inicio | INUDI Promoción Docente')
@section('content')
<div class="heading"><div><h1>Inicio</h1><p class="muted">Bienvenido, {{ $user->name }}.</p></div><span class="badge active">Cuenta activa</span></div>
<div class="grid"><section class="card"><h2>Cuenta personal</h2><p>Usuario: <strong>{{ $user->username }}</strong></p><p>Rol: {{ ucfirst($user->role) }}</p><div class="sub"><a href="{{ route('inudi.password.edit') }}" class="btn soft">Cambiar contraseña</a></div></section>
@if($user->role === 'administrador')
<section class="card"><h2>Gestión de usuarios</h2><p class="muted">Cree cuentas de docentes, actualice sus datos y gestione su estado de acceso.</p><div class="sub"><a class="btn" href="{{ route('inudi.users.index') }}">Administrar usuarios</a></div></section>
@else
<section class="card"><h2>Mi expediente</h2><p class="muted">Registre y gestione los m&eacute;ritos y documentos de su expediente individual.</p><div class="sub"><a class="btn" href="{{ route('inudi.dossier') }}">Abrir mi expediente</a></div></section>
@endif
</div>
@endsection
