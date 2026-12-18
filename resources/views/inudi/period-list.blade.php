@extends('inudi.layout')
@section('title','Mis expedientes')
@section('content')
<div class="heading"><div><h1>Mis expedientes</h1><p class="muted">Seleccione un expediente para trabajar con sus propios méritos, evidencias y reportes.</p></div><a class="btn soft" href="{{ route('dashboard') }}">Inicio</a></div>
<div class="notice">Cada expediente tiene su periodo y calificación independiente. Archivar conserva todas las evidencias y suspende su uso hasta restaurarlo.</div>
<div class="grid" style="align-items:start">
<section class="card"><h2>Expedientes registrados</h2>
@forelse($periods as $p)
<div style="padding:14px 0;border-bottom:1px solid var(--line)">
<div class="actions" style="justify-content:space-between"><strong>{{ $p->title }}</strong><span class="badge {{ $p->archived_at?'inactive':'active' }}">{{ $p->archived_at?'Archivado':(($current && $current->id===$p->id)?'Seleccionado':'Disponible') }}</span></div>
<p class="muted">{{ ucfirst($p->category) }} → {{ $p->category==='auxiliar'?'Asociado':'Principal' }} · {{ $p->category_start }} a {{ $p->period_end??'hoy' }}</p><p>{{ $p->merit_count }} méritos registrados (incluye archivados)</p>
<div class="actions sub">
@if(!$p->archived_at)
<form method="POST" action="{{ route('inudi.periods.select',$p->id) }}">@csrf<button class="btn small">{{ ($current && $current->id===$p->id)?'Abrir':'Seleccionar' }}</button></form>
@if($current && $current->id===$p->id)<a class="btn soft small" href="{{ route('inudi.period.edit') }}">Editar evaluación</a>@endif
<form method="POST" action="{{ route('inudi.periods.archive',$p->id) }}" onsubmit="return confirm('¿Archivar el expediente? Se conservarán todos sus documentos.')">@csrf @method('PATCH')<input type="hidden" name="archived" value="1"><button class="btn danger small">Archivar</button></form>
@else
<form method="POST" action="{{ route('inudi.periods.archive',$p->id) }}">@csrf @method('PATCH')<input type="hidden" name="archived" value="0"><button class="btn soft small">Restaurar</button></form>
@endif
</div>
@if(!$p->archived_at)<details><summary>Renombrar</summary><form method="POST" action="{{ route('inudi.periods.rename',$p->id) }}">@csrf @method('PATCH')<div class="field"><label>Nombre del expediente</label><input name="title" maxlength="160" required value="{{ $p->title }}"></div><button class="btn soft small">Guardar nombre</button></form></details>@endif
</div>
@empty<p class="muted">Todavía no ha creado expedientes.</p>@endforelse
</section>
<section class="card"><h2>Nuevo expediente</h2><form action="{{ route('inudi.periods.store') }}" method="POST">@csrf
<div class="field"><label for="title">Nombre</label><input id="title" name="title" maxlength="160" value="{{ old('title') }}" placeholder="Promoción a asociado — 2027" required></div>
<div class="field"><label for="category">Categoría actual</label><select id="category" name="category" style="padding:10px"><option value="auxiliar" @selected(old('category')==='auxiliar')>Auxiliar</option><option value="asociado" @selected(old('category')==='asociado')>Asociado</option></select></div>
<div class="field"><label for="start">Inicio de categoría</label><input id="start" type="date" name="start" required value="{{ old('start') }}"></div>
<div class="field"><label for="end">Fecha de corte (opcional)</label><input id="end" type="date" name="end" value="{{ old('end') }}"></div>
<button class="btn full">Crear expediente</button></form></section>
</div>
@endsection
