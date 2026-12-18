@extends('inudi.layout')
@section('title','Mi expediente digital')
@section('content')
<div class="heading"><div><h1>Mi expediente digital</h1><p class="muted">Méritos, evidencias y calificación acumulada de promoción docente.</p></div>
<!-- INUDI EXPORTACION FASE6 -->
@if($snapshot)<div class="actions"><a class="btn soft" href="{{ route('inudi.exports.index') }}">Reportes y exportaci&oacute;n</a></div>@endif
@if($snapshot)<a class="btn" href="{{ route('inudi.merits.create') }}">+ Registrar mérito</a>@endif</div>
@if(!$snapshot)
<section class="card"><h2>Configure su periodo de evaluación</h2><p class="muted">Antes de incorporar documentos, indique la categoría actual y la fecha a partir de la cual se evaluarán los méritos.</p><div class="sub"><a class="btn" href="{{ route('inudi.period.edit') }}">Configurar mi evaluación</a></div></section>
@else
@php($score=$snapshot['scores'])
@php($active=collect($snapshot['merits'])->filter(fn($x)=>$x['merit']->archived_at===null))
@php($nFiles=$active->sum(fn($x)=>count($x['documents'])))
@php($observed=$active->filter(fn($x)=>!in_array($x['score']['status'],['Computable','Tope criterio']))->count())
<div class="notice">{{ $snapshot['catalog']['regulation']->name }} · {{ ucfirst($snapshot['period']->category) }} → {{ $snapshot['period']->category==='auxiliar'?'Asociado':'Principal' }} · {{ $snapshot['period']->category_start }} a {{ $snapshot['period']->period_end??'hoy' }}. Autoevaluación; no sustituye el pronunciamiento oficial.</div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
<section class="card"><small>Puntaje computable</small><h1 style="color:#177453">{{ number_format($score['total'],2,',','.') }} / 100</h1><p class="muted">{{ $score['total']>=$score['threshold']?'Umbral estimado alcanzado':'Umbral: '.$score['threshold'].' puntos' }}</p></section>
<section class="card"><small>Méritos activos</small><h1>{{ $active->count() }}</h1><p class="muted">{{ $nFiles }} evidencias</p></section>
<section class="card"><small>Observados / pendientes</small><h1>{{ $observed }}</h1><p class="muted">Revise admisibilidad</p></section>
<section class="card"><small>Disponible para máximo</small><h1>{{ number_format(100-$score['total'],2,',','.') }}</h1><p class="muted">Puntos hasta alcanzar 100</p></section>
</div>
<div class="card"><h2>Calificación por criterio</h2><div class="table-wrap"><table class="table"><thead><tr><th>Criterio</th><th>Avance</th><th>Bruto</th><th>Computable</th><th>Máximo</th></tr></thead><tbody>
@foreach($score['totals'] as $c)
<tr><td>{{ $c['id'] }}. {{ $c['label'] }}</td><td style="min-width:110px"><div style="height:8px;background:#e3eaf0;border-radius:8px;overflow:hidden;margin-top:7px"><div style="height:100%;background:{{ $c['score'] >= $c['cap']?'#177453':'#275c8c' }};width:{{ $c['score']/$c['cap']*100 }}%"></div></div></td><td>{{ number_format($c['raw'],2,',','.') }}</td><td><strong>{{ number_format($c['score'],2,',','.') }}</strong></td><td>{{ $c['cap'] }}</td></tr>
@endforeach
</tbody></table></div></div>
<div class="card"><div class="heading" style="margin-bottom:8px"><div><h2>Registro de méritos</h2><p class="muted">La calificación se recalcula para todo el expediente, aunque utilice filtros.</p></div></div>
<form method="GET" action="{{ route('inudi.dossier') }}" class="search" style="flex-wrap:wrap">
<div class="field" style="min-width:180px"><label for="q">Buscar título, entidad o identificador</label><input name="q" id="q" value="{{ $q }}"></div>
<div class="field"><label for="criterion">Criterio</label><select name="criterion" id="criterion" style="padding:10px;max-width:280px"><option value="0">Todos</option>@foreach($snapshot['catalog']['criteria'] as $c)<option value="{{ $c['id'] }}" @selected($criterion===$c['id'])>{{ $c['id'] }}. {{ $c['label'] }}</option>@endforeach</select></div>
<div class="field"><label for="status">Estado</label><select id="status" name="status" style="padding:10px"><option value="active" @selected($status==='active')>Activos</option><option value="observed" @selected($status==='observed')>Observados</option><option value="archived" @selected($status==='archived')>Archivados</option><option value="all" @selected($status==='all')>Todos</option></select></div>
<button class="btn soft">Filtrar</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Documento / mérito</th><th>Fecha</th><th>Bruto</th><th>Computable</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
@forelse($filtered as $x)
@php($m=$x['merit']) @php($s=$x['score'])
<tr><td style="min-width:230px"><strong>{{ $m->title }}</strong><br><small>{{ $m->rule }} · {{ $x['rule']['label']??'' }}</small>
@foreach($x['documents'] as $doc)
<div style="margin-top:5px">@if($doc->available)<a href="{{ route('inudi.documents.download',$doc->id) }}">Descargar {{ $doc->original_name }}</a>@else<span style="color:#a12c35">No disponible: {{ $doc->original_name }}</span>@endif</div>
@endforeach
</td><td>{{ $m->end_date }}</td><td>{{ number_format($s['raw'],2,',','.') }}</td><td><strong>{{ number_format($s['score'],2,',','.') }}</strong></td><td><span class="badge {{ in_array($s['status'],['Computable','Tope criterio'])?'active':'inactive' }}">{{ $s['status'] }}</span><br><small>{{ $s['reason'] }}</small></td><td><div class="actions">
@if(!$m->archived_at)<a class="btn soft small" href="{{ route('inudi.merits.edit',$m->id) }}">Editar</a>@endif
<form method="POST" action="{{ route('inudi.merits.archive',$m->id) }}">@csrf @method('PATCH')<input type="hidden" name="archived" value="{{ $m->archived_at?'0':'1' }}"><button class="btn {{ $m->archived_at?'soft':'danger' }} small">{{ $m->archived_at?'Restaurar':'Archivar' }}</button></form>
</div></td></tr>
@empty <tr><td colspan="6">Aún no hay méritos que coincidan con estos filtros.</td></tr> @endforelse
</tbody></table></div></div>
@endif
@endsection
