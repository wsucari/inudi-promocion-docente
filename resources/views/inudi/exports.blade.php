@extends('inudi.layout')
@section('title','Reportes y exportación')
@section('content')
<div class="heading"><div><h1>Reportes y exportación</h1><p class="muted">Expediente: {{ $data['period']->title }}</p></div><a class="btn soft" href="{{ route('inudi.dossier') }}">Volver al expediente</a></div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
<section class="card"><small>Puntaje computable</small><h1 style="color:#177453">{{ number_format($data['scores']['total'],2,',','.') }} / 100</h1><p class="muted">Umbral estimado: {{ $data['scores']['threshold'] }}</p></section>
<section class="card"><small>Méritos incluidos</small><h1>{{ count($data['merits']) }}</h1><p class="muted">{{ $data['archived'] }} archivados excluidos</p></section>
<section class="card"><small>Documentos activos</small><h1>{{ count($data['documents']) }}</h1><p class="muted">{{ number_format($data['bytes']/1048576,2,',','.') }} MB de evidencias</p></section>
</div>
<div class="notice">Incluye todos los méritos activos, también los observados y no computables. Los archivados y las evidencias desvinculadas no se incorporan. No se modifican sus documentos.</div>
@if(collect($data['documents'])->contains(fn($d)=>!$d['available']))
<div class="error">Hay documentos faltantes. Revise su expediente antes de exportar.</div>
@endif
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
@foreach([
['zip','Expediente completo (.zip)','PDF, Excel, documentos originales organizados e índice de integridad.'],
['pdf','Informe de autoevaluación (.pdf)','Resumen por criterio, detalle de méritos, resultados y observaciones.'],
['xlsx','Calificación detallada (.xlsx)','Libro con hojas de resumen, méritos y documentos.'],
] as [$type,$label,$desc])
<section class="card"><h2>{{ $label }}</h2><p class="muted">{{ $desc }}</p>
<form method="POST" action="{{ route('inudi.exports.download',$type) }}" class="sub">@csrf<input type="hidden" name="period_id" value="{{ $data['period']->id }}"><button class="btn {{ $type==='zip'?'':'soft' }} full">Descargar {{ strtoupper($type) }}</button></form>
</section>
@endforeach
</div>
<section class="card"><h2>Organización del ZIP</h2><pre style="white-space:pre-wrap;color:#38556d">01_Reportes/
  Informe_autoevaluacion.pdf
  Calificacion_detallada.xlsx
02_Documentos/
  Criterio / Subcriterio / Folio / Evidencias
03_Indice/
  manifest.json
LEEME.txt</pre><p class="muted">Cada archivo original conserva su contenido binario. Los nombres se normalizan para compatibilidad con Windows. El Excel y el manifiesto vinculan nombres originales y rutas.</p></section>
@endsection
