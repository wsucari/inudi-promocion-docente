@extends('inudi.layout')
@section('title','Mi evaluación')
@section('content')
<div class="heading"><div><h1>Mi evaluación</h1><p class="muted">Categoría y periodo al que deberán pertenecer los méritos.</p></div></div>
<div class="card" style="max-width:850px">
<p><strong>{{ $period?->title??"Nuevo expediente" }}</strong> · <a href="{{ route('inudi.periods.index') }}">Mis expedientes</a></p>
<form action="{{ route('inudi.period.save') }}" method="POST">@csrf
<input type="hidden" name="period_id" value="{{ $period?->id }}">
<div class="grid">
<div class="field"><label for="category">Categoría actual</label><select id="category" name="category" style="padding:10px;border:1px solid #cbd8e3;border-radius:7px;background:white"><option value="auxiliar" @selected(old('category',$period?->category)==='auxiliar')>Auxiliar → Asociado (50 puntos)</option><option value="asociado" @selected(old('category',$period?->category)==='asociado')>Asociado → Principal (60 puntos)</option></select></div>
<div class="field"><label for="start">Fecha de inicio en categoría actual</label><input type="date" id="start" name="start" value="{{ old('start',$period?->category_start) }}" required></div>
<div class="field"><label for="end">Fecha de cierre (opcional)</label><input type="date" id="end" name="end" value="{{ old('end',$period?->period_end) }}"><small>Vacía: hasta la fecha de cálculo.</small></div>
<div class="field"><label for="faculty">Facultad</label><input id="faculty" name="faculty" maxlength="160" value="{{ old('faculty',$period?->faculty) }}"></div>
<div class="field"><label for="department">Departamento académico</label><input id="department" name="department" maxlength="160" value="{{ old('department',$period?->department) }}"></div>
</div>
<p class="muted sub">{{ $regulation->name }}</p>
<h2>Declaración personal de requisitos (Art. 11)</h2><p class="muted">No sustituye los documentos oficiales. Marque solo los requisitos que puede acreditar.</p>
@foreach($requirements as $key=>$label)
<div style="margin:10px 0"><label><input type="checkbox" name="requirements[{{ $key }}]" value="1" @checked(old('requirements.'.$key,$checked[$key]??false))> {{ $label }}</label></div>
@endforeach
<button class="btn">Guardar periodo</button></form>
</div>
@endsection
