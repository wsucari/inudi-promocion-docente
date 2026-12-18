@extends('inudi.layout')
@section('title','Gestión de usuarios')
@section('content')
<div class="heading"><div><h1>Gestión de usuarios</h1><p class="muted">Administre las cuentas de acceso de los docentes.</p></div><a class="btn" href="{{ route('inudi.users.create') }}">Registrar docente</a></div>
<div class="card">
<form action="{{ route('inudi.users.index') }}" method="GET" class="search"><div class="field"><label for="q">Buscar por nombre o usuario</label><input name="q" id="q" type="search" value="{{ $q }}" maxlength="100"></div><button class="btn soft">Buscar</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Docente / usuario</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
@forelse($users as $row)
<tr><td><strong>{{ $row->name }}</strong><br><small>{{ $row->username }}</small></td><td>{{ ucfirst($row->role) }}</td><td><span class="badge {{ $row->active ? 'active' : 'inactive' }}">{{ $row->active ? 'Activo' : 'Inactivo' }}</span>
@if($row->must_change_password)<br><small>Clave temporal</small>@endif</td><td>
@if($row->role === 'docente')<div class="actions"><a class="btn soft small" href="{{ route('inudi.users.edit',$row) }}">Editar</a>
<form action="{{ route('inudi.users.status',$row) }}" method="POST">@csrf @method('PATCH')<input type="hidden" name="active" value="{{ $row->active ? '0' : '1' }}"><button type="submit" class="btn {{ $row->active ? 'danger' : 'soft' }} small">{{ $row->active ? 'Desactivar' : 'Activar' }}</button></form></div>
@else <small>Administración por consola</small> @endif
</td></tr>
@empty <tr><td colspan="4">No se encontraron usuarios.</td></tr> @endforelse
</tbody></table></div>
<div class="page-controls"><small>{{ $users->total() }} usuario(s)</small><div class="actions">@if($users->previousPageUrl())<a class="btn soft small" href="{{ $users->previousPageUrl() }}">Anterior</a>@endif @if($users->nextPageUrl())<a class="btn soft small" href="{{ $users->nextPageUrl() }}">Siguiente</a>@endif</div></div>
</div>
@endsection
