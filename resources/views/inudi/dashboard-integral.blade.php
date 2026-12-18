@extends('inudi.layout')
@section('title','Panel de promoción docente')
@section('content')
<style>
.dash-hero{background:#17334c;color:#fff;border-radius:13px;padding:22px 24px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}.dash-hero .muted{color:#d0dfe9}.dash-hero .btn{background:#fff;color:#17334c;border-color:#fff}.dash-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}.dash-stat{margin-bottom:0;padding:17px}.dash-stat .num{font-size:29px;line-height:1.2;font-weight:760;margin:6px 0;color:#17334c;font-variant-numeric:tabular-nums}.dash-section{margin-top:16px}.dash-cols{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:16px;align-items:start}.dash-rail{height:9px;border-radius:8px;background:#e7edf2;overflow:hidden;position:relative}.dash-rail span{display:block;height:100%;background:#275c8c;border-radius:8px}.dash-rail span.full{background:#177453}.dash-rail .threshold-marker{position:absolute;height:100%;width:2px;background:#101f2b;top:0;border-radius:0}.dash-list{list-style:none;padding:0;margin:10px 0 0}.dash-list li{padding:9px 0;border-bottom:1px solid var(--line)}.dash-list li:last-child{border-bottom:0}.dash-link{display:flex;align-items:center;justify-content:space-between;gap:8px}.dash-num{white-space:nowrap;font-weight:700;font-variant-numeric:tabular-nums}.dash-req{display:flex;justify-content:space-between;gap:10px;align-items:start}.dash-req .badge{white-space:nowrap}.dash-caption{font-size:12px;color:#607184}.dash-title{font-size:16px}.dash-metric{font-size:38px;font-weight:780;font-variant-numeric:tabular-nums;line-height:1.2}.dash-main-score{min-width:180px}.dash-main-score small{color:#d0dfe9}.dash-actions{display:flex;gap:8px;flex-wrap:wrap}.dash-hero .badge{color:#17334c;background:#dce9f3}.dash-chart{min-width:90px}.dash-table td{padding:9px 6px}.dash-note{font-size:12px;color:#607184;margin-top:8px}.dash-empty{padding:22px}.dash-hero a:hover{filter:brightness(.96)}
@media(max-width:1000px){.dash-cols{grid-template-columns:1fr}}@media(max-width:560px){.dash-hero{padding:16px}.dash-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dash-stat .num{font-size:23px}.dash-table th,.dash-table td{font-size:12px}}
</style>
<div class="heading"><div><h1>Panel de promoción docente</h1><p class="muted">{{ $user->name }} · Expediente personal</p></div><div class="dash-actions"><a class="btn soft" href="{{ route('inudi.periods.index') }}">Mis expedientes</a><a class="btn soft" href="{{ route('inudi.period.edit') }}">Mi evaluación</a></div></div>
@if(!$dashboard)
<section class="card dash-empty"><h2>Configure su evaluación</h2><p class="muted">Indique su categoría actual y el periodo de evaluación para visualizar los puntajes y requisitos de su expediente.</p><div class="sub"><a class="btn" href="{{ route('inudi.period.edit') }}">Configurar evaluación</a></div></section>
<div class="grid"><section class="card"><h2>Reglamento</h2><p class="muted">Consulte criterios y subcriterios de promoción.</p><div class="sub"><a href="{{ route('inudi.regulation') }}" class="btn soft">Ver reglamento</a></div></section><section class="card"><h2>Simulador</h2><p class="muted">Explore el puntaje estimado de un mérito sin modificar el expediente.</p><div class="sub"><a href="{{ route('inudi.simulator') }}" class="btn soft">Simular mérito</a></div></section></div>
@else
@php($d=$dashboard)
@php($p=$d['period'])
<div class="dash-hero">
<div><span class="badge">{{ ucfirst($p->category) }} → {{ $p->category==='auxiliar'?'Asociado':'Principal' }}</span><h2 style="font-size:23px;margin:8px 0">{{ $p->title }}</h2><p class="muted">{{ $d['regulation'] }}</p><p class="muted">{{ $p->category_start }} a {{ $p->period_end??'hoy' }}</p><div class="dash-actions" style="margin-top:14px"><a class="btn" href="{{ route('inudi.merits.create') }}">+ Registrar mérito</a><a class="btn" href="{{ route('inudi.exports.index') }}">Reportes y exportación</a></div></div>
<div class="dash-main-score"><small>Puntaje computable</small><div class="dash-metric">{{ number_format($d['total'],2,',','.') }} <span style="font-size:18px;color:#d0dfe9">/ {{ $d['capacity'] }}</span></div><p>{{ $d['thresholdMet']?'Umbral estimado alcanzado':'Umbral estimado: '.$d['threshold'].' puntos' }}</p></div>
</div>
<div class="dash-stats">
<section class="card dash-stat"><small>Brecha al umbral</small><div class="num">{{ number_format($d['gap'],2,',','.') }}</div><p class="muted">Puntos restantes</p></section>
<section class="card dash-stat"><small>Méritos activos</small><div class="num">{{ $d['active'] }}</div><p class="muted">{{ $d['archived'] }} archivados</p></section>
<section class="card dash-stat"><small>Evidencias activas</small><div class="num">{{ $d['documents'] }}</div><p class="muted">{{ $d['missing'] }} archivos faltantes</p></section>
<section class="card dash-stat"><small>Observados</small><div class="num" style="color:{{ $d['observedCount']?'#a12c35':'#177453' }}">{{ $d['observedCount'] }}</div><a href="{{ route('inudi.dossier',['status'=>'observed']) }}">Revisar méritos</a></section>
<section class="card dash-stat"><small>Requisitos declarados</small><div class="num">{{ $d['declaredCount'] }} / {{ count($d['requirements']) }}</div><a href="{{ route('inudi.period.edit') }}">Actualizar</a></section>
</div>
<div class="card dash-section">
<div class="dash-link"><h2>Avance de calificación</h2><strong>{{ number_format($d['total'],2,',','.') }} / {{ $d['capacity'] }}</strong></div>
<div class="dash-rail" role="progressbar" aria-label="Puntaje de autoevaluación" aria-valuenow="{{ $d['total'] }}" aria-valuemin="0" aria-valuemax="{{ $d['capacity'] }}" style="height:14px;margin:14px 0 6px"><span class="{{ $d['thresholdMet']?'full':'' }}" style="width:{{ min(100,$d['total']/max(1,$d['capacity'])*100) }}%"></span><i class="threshold-marker" style="left:{{ $d['threshold']/max(1,$d['capacity'])*100 }}%"></i></div>
<div class="dash-link dash-caption"><span>0 puntos</span><span>Umbral estimado: {{ $d['threshold'] }}</span><span>{{ $d['capacity'] }} máximo</span></div>
<p class="dash-note">La autoevaluación no certifica la admisibilidad ni garantiza la promoción. Los requisitos declarados se verifican independientemente del puntaje.</p>
@if(!$d['validPeriod'])<div class="error">Revise las fechas de su periodo de evaluación.</div>@endif
</div>
<div class="dash-cols">
<section class="card"><div class="dash-link"><h2>Avance por criterio</h2><span class="badge">{{ $d['saturated'] }} topes alcanzados</span></div>
<div class="table-wrap"><table class="table dash-table"><thead><tr><th>Criterio</th><th style="min-width:90px">Avance</th><th>Computable / máx.</th><th>Margen</th></tr></thead><tbody>
@foreach($d['criteria'] as $c)
<tr><td><a href="{{ route('inudi.dossier',['criterion'=>$c['id']]) }}">{{ $c['id'] }}. {{ $c['label'] }}</a></td><td class="dash-chart"><div class="dash-rail" title="{{ number_format($c['percent'],1) }}%"><span class="{{ $c['remaining']<=0?'full':'' }}" style="width:{{ $c['percent'] }}%"></span></div></td><td class="dash-num">{{ number_format($c['score'],2,',','.') }} / {{ $c['cap'] }}</td><td>{{ number_format($c['remaining'],2,',','.') }}</td></tr>
@endforeach
</tbody></table></div><p class="dash-note">Margen: diferencia aritmética entre el máximo del criterio y el puntaje computado; no representa puntos garantizados.</p></section>
<div>
<section class="card"><h2>Revisión de requisitos</h2><p class="muted">Declaración personal en Mi evaluación.</p><ul class="dash-list">
@foreach($d['requirements'] as $r)
<li class="dash-req"><span>{{ $r['label'] }}</span><span class="badge {{ $r['declared']?'active':'inactive' }}">{{ $r['declared']?'Declarado':'Por revisar' }}</span></li>
@endforeach
</ul><div class="sub"><a href="{{ route('inudi.period.edit') }}" class="btn soft full">Revisar declaraciones</a></div></section>
<section class="card"><h2>Mayor margen por criterio</h2><p class="muted">Criterios con mayor diferencia hasta su tope.</p><ul class="dash-list">@forelse($d['gaps'] as $g)<li class="dash-link"><a href="{{ route('inudi.dossier',['criterion'=>$g['id']]) }}">{{ $g['id'] }}. {{ $g['label'] }}</a><span class="dash-num">{{ number_format($g['remaining'],2,',','.') }}</span></li>@empty<li>No hay margen disponible.</li>@endforelse</ul></section>
</div></div>
<div class="dash-cols">
<section class="card"><div class="dash-link"><h2>Méritos por revisar</h2><a href="{{ route('inudi.dossier',['status'=>'observed']) }}">Ver todos</a></div>
<ul class="dash-list">@forelse($d['observed'] as $x)<li><a href="{{ route('inudi.merits.edit',$x['merit']->id) }}"><strong>{{ $x['merit']->title }}</strong></a><p><span class="badge inactive">{{ $x['score']['status'] }}</span> @if($x['missing'])<span class="badge inactive">Archivo faltante</span>@endif</p><div class="dash-caption">{{ $x['score']['reason'] }}</div></li>@empty<li>No hay méritos activos observados.</li>@endforelse</ul></section>
<section class="card"><div class="dash-link"><h2>Actividad reciente</h2><a href="{{ route('inudi.dossier') }}">Mi expediente</a></div><ul class="dash-list">@forelse($d['recent'] as $x)<li class="dash-link"><div><a href="{{ route('inudi.merits.edit',$x['merit']->id) }}">{{ $x['merit']->title }}</a><div class="dash-caption">{{ $x['merit']->rule }} · {{ $x['score']['status'] }}</div></div><span class="dash-num">{{ number_format($x['score']['score'],2,',','.') }}</span></li>@empty<li>Aún no hay méritos activos.</li>@endforelse</ul></section>
</div>
<div class="dash-actions"><a class="btn soft" href="{{ route('inudi.regulation') }}">Consultar reglamento</a><a class="btn soft" href="{{ route('inudi.simulator') }}">Simulador</a><a class="btn soft" href="{{ route('inudi.dossier') }}">Mi expediente</a></div>
@endif
@endsection
