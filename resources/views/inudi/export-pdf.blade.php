<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Informe de autoevaluación docente</title>
<style>
@page{margin:34px 38px 38px}body{font-family:"DejaVu Sans",sans-serif;color:#243449;font-size:9px;line-height:1.35}h1{font-size:19px;margin:8px 0 3px;color:#17334c}h2{font-size:13px;color:#17334c;margin:16px 0 7px}p{margin:4px 0}.brand{font-size:10px;font-weight:bold;color:#275c8c;border-bottom:2px solid #275c8c;padding-bottom:6px}.muted{color:#536577;font-size:8px}.score{background:#edf3f7;border-left:3px solid #275c8c;padding:10px;margin:12px 0;font-size:10px}.score strong{font-size:19px;color:#17334c}.table{width:100%;border-collapse:collapse;table-layout:fixed;margin:7px 0}.table th{background:#234763;color:white;font-size:8px;text-align:left}.table td,.table th{padding:5px 6px;border-bottom:1px solid #dce4ec;vertical-align:top;word-wrap:break-word}.table td.num,.table th.num{text-align:right}.table thead{display:table-header-group}.table tr{page-break-inside:avoid}.detail{margin:9px 0;border-bottom:1px solid #dce4ec;padding-bottom:8px;page-break-inside:avoid}.detail h3{font-size:10px;margin:0 0 4px;color:#17334c}.detail p{word-wrap:break-word}.tag{font-weight:bold;color:#234763}.page{page-break-before:always}.foot{font-size:8px;color:#536577;border-top:1px solid #dce4ec;margin-top:12px;padding-top:5px}
</style></head><body>
<div class="brand">INUDI · PROMOCIÓN DOCENTE | UNIVERSIDAD NACIONAL DEL ALTIPLANO DE PUNO</div>
<h1>Informe de autoevaluación</h1>
<p class="muted">{{ $data['regulation'] }} · Documento de uso personal, no certificación oficial.</p>
@php($p=$data['period'])
@php($score=$data['scores'])
<table class="table"><tbody>
<tr><td style="width:28%"><strong>Docente</strong></td><td>{{ $data['person'] }}</td></tr>
<tr><td><strong>Expediente</strong></td><td>{{ $p->title }} (E{{ $p->id }})</td></tr>
<tr><td><strong>Promoción</strong></td><td>{{ ucfirst($p->category) }} a {{ $p->category==='auxiliar'?'Asociado':'Principal' }}</td></tr>
<tr><td><strong>Periodo de evaluación</strong></td><td>{{ $p->category_start }} a {{ $p->period_end??substr($data['generated'],0,10) }}</td></tr>
<tr><td><strong>Generación (Lima)</strong></td><td>{{ $data['generated'] }} · {{ $data['reference'] }}</td></tr>
</tbody></table>
<div class="score"><strong>{{ number_format($score['total'],2,',','.') }} / 100</strong><p>Umbral estimado: {{ $score['threshold'] }} puntos · {{ $score['total'] >= $score['threshold']?'Umbral estimado alcanzado':'Umbral estimado aún no alcanzado' }}</p><p>{{ count($data['merits']) }} méritos activos · {{ count($data['documents']) }} evidencias · {{ $data['archived'] }} archivados excluidos</p></div>
<h2>Resumen de calificación</h2>
<table class="table"><thead><tr><th style="width:7%">N.º</th><th style="width:56%">Criterio</th><th class="num">Bruto</th><th class="num">Computable</th><th class="num">Máximo</th></tr></thead><tbody>
@foreach($score['totals'] as $c)
<tr><td>{{ $c['id'] }}</td><td>{{ $c['label'] }}</td><td class="num">{{ number_format($c['raw'],2,',','.') }}</td><td class="num">{{ number_format($c['score'],2,',','.') }}</td><td class="num">{{ number_format($c['cap'],2,',','.') }}</td></tr>
@endforeach
<tr><td colspan="3"><strong>Total computable</strong></td><td class="num"><strong>{{ number_format($score['total'],2,',','.') }}</strong></td><td class="num">100</td></tr>
</tbody></table>
<p class="foot">Los puntajes se calculan con el motor reglamentario sobre los datos y sustentos registrados por el docente. Alcanzar el umbral no sustituye la evaluación de requisitos y la decisión de la autoridad universitaria.</p>
<div class="page"></div><h2>Relación de méritos y evidencias</h2>
@forelse($data['merits'] as $x)
@php($m=$x['merit'])
@php($sc=$x['score'])
<div class="detail"><h3>{{ $x['folio'] }} · {{ $m->rule }} — {{ $m->title }}</h3>
<p class="muted">{{ $x['rule']['label'] }} · {{ $m->start_date }} a {{ $m->end_date }} @if($m->institution)· {{ $m->institution }} @endif</p>
<p>Base: {{ number_format($sc['base'],2,',','.') }} · Extra: {{ number_format($sc['bonus'],2,',','.') }} · Bruto: {{ number_format($sc['raw'],2,',','.') }} · <span class="tag">Computable: {{ number_format($sc['score'],2,',','.') }}</span></p>
<p><strong>{{ $sc['status'] }}</strong> @if($sc['reason'])— {{ $sc['reason'] }}@endif</p>
@if($m->identifier)<p>Referencia: {{ $m->identifier }}</p>@endif
<p><strong>Documentos ({{ count($x['evidence']) }}):</strong>
@forelse($x['evidence'] as $r) {{ $r['original'] }}@if(!$loop->last); @endif @empty Sin evidencia activa. @endforelse
</p></div>
@empty<p>No hay méritos activos registrados.</p>@endforelse
<p class="foot">El Excel y el manifiesto del ZIP contienen los identificadores, rutas y huellas SHA-256 de las evidencias. Los archivos archivados o desvinculados no se incluyen.</p>
</body></html>
