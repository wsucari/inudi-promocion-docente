@extends('inudi.layout')
@section('title','Reglamento de promoción')
@section('content')
<div class="heading"><div><h1>Reglamento de promoción</h1><p class="muted">{{ $catalog['regulation']->name }} · {{ $catalog['regulation']->source }}</p></div><a class="btn" href="{{ route('inudi.simulator') }}">Simular puntaje</a></div>
<div class="grid"><section class="card"><h2>{{ count($catalog['criteria']) }} criterios</h2><p class="muted">100 puntos computables · auxiliar a asociado 50 · asociado a principal 60.</p></section><section class="card"><h2>{{ count($catalog['rules']) }} subcriterios</h2><p class="muted">Versión normativa de solo lectura. El expediente quedará vinculado a esta versión.</p></section></div>
<div class="notice">Solo promoción docente. Salvo grados y títulos (I) e idiomas (XII), los méritos deben corresponder a la categoría actual. Las evidencias y bonificaciones serán comprobadas por el docente y, finalmente, por la comisión oficial.</div>
@foreach($catalog['criteria'] as $c)
<details class="card" style="margin-bottom:10px"><summary style="cursor:pointer;font-weight:650">{{ $c['id'] }}. {{ $c['label'] }} — {{ number_format($c['cap'],0) }} puntos máximos</summary>
<div class="table-wrap"><table class="table"><thead><tr><th>Subcriterio</th><th>Puntaje</th><th>Condiciones y bonificaciones</th></tr></thead><tbody>
@foreach($catalog['rules'] as $r)
@if($r['c']===$c['id'])
<tr><td><strong>{{ $r['code'] }} · {{ $r['label'] }}</strong></td><td>
@if($r['formula']==='load') (C − Cmin) × 1,2
@elseif($r['formula']==='performance') (D − 10) × 0,5
@else {{ number_format($r['rate'],2,',','.') }} / {{ $r['unit'] }}
@if($r['co']!==null)<br>Coautor: {{ number_format($r['co'],2,',','.') }} @endif
@endif
@if($r['max']!==null)<br><small>Límite: {{ $r['max'] }}</small>@endif
</td><td>{{ $r['proof'] }} @if($r['parallel'])<br><small>Sin tiempos paralelos.</small>@endif
@foreach($r['bonus'] as $b) @if($b[0]!=='none')<br><small>{{ $b[1] }}: +{{ $b[2] }}</small>@endif @endforeach</td></tr>
@endif
@endforeach
</tbody></table></div></details>
@endforeach
@endsection
