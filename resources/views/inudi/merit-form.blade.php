@extends('inudi.layout')
@section('title',$merit?'Editar mérito':'Registrar mérito')
@section('content')
<div class="heading"><div><h1>{{ $merit?'Editar mérito':'Registrar mérito' }}</h1><p class="muted">Seleccione el subcriterio y adjunte evidencia documental.</p></div><a class="btn soft" href="{{ route('inudi.dossier') }}">Volver a mi expediente</a></div>
<div class="card"><form method="POST" enctype="multipart/form-data" action="{{ $merit?route('inudi.merits.update',$merit->id):route('inudi.merits.store') }}">@csrf <input type="hidden" name="period_id" value="{{ $period->id }}"> @if($merit) @method('PATCH') @endif
<div class="grid">
<div class="field"><label for="criterion">Criterio</label><select id="criterion" style="padding:10px;max-width:100%">
@foreach($catalog['criteria'] as $c)<option value="{{ $c['id'] }}">{{ $c['id'] }}. {{ $c['label'] }}</option>@endforeach
</select></div>
<div class="field"><label for="rule">Subcriterio</label><select name="rule" id="rule" required style="padding:10px;max-width:100%">
@foreach($catalog['rules'] as $r)<option data-criterion="{{ $r['c'] }}" value="{{ $r['code'] }}" @selected(old('rule',$merit?->rule??'9.1b')===$r['code'])>{{ $r['code'] }} · {{ $r['label'] }}</option>@endforeach
</select></div></div>
<p class="muted">Expediente: {{ $period->title }}</p><div class="notice" id="proof"></div>
<div class="field"><label for="title">Nombre o título del mérito</label><input id="title" name="title" value="{{ old('title',$merit?->title) }}" required maxlength="240"></div>
<div class="grid">
<div class="field"><label for="start">Fecha de inicio (si corresponde)</label><input type="date" id="start" name="start" value="{{ old('start',$merit?->start_date) }}"><small>Obligatoria para cursos con restricción de periodos simultáneos.</small></div>
<div class="field"><label for="date">Fecha final o emisión</label><input type="date" name="date" id="date" value="{{ old('date',$merit?->end_date??now('America/Lima')->toDateString()) }}" required></div>
<div class="field"><label for="institution">Entidad o universidad</label><input name="institution" id="institution" maxlength="200" value="{{ old('institution',$merit?->institution) }}"></div>
<div class="field"><label for="ref">DOI, ISBN, resolución u otro identificador</label><input name="ref" id="ref" maxlength="200" value="{{ old('ref',$merit?->identifier) }}"></div>
<div class="field" id="qtyBox"><label for="qty">Cantidad <span id="unit"></span></label><input type="number" min=".01" max="120" step=".01" id="qty" name="qty" value="{{ old('qty',$merit?->quantity??1) }}"></div>
<div class="field" id="roleBox"><label for="role">Autoría</label><select id="role" name="role" style="padding:10px"><option value="author" @selected(old('role',$merit?->author_role??'author')==='author')>Autor / autor principal</option><option value="co" @selected(old('role',$merit?->author_role??'author')==='co')>Coautor</option></select></div>
<div class="field" id="bonusBox"><label for="bonus">Bonificación normativa</label><select id="bonus" name="bonus" style="padding:10px"></select></div>
<div class="field" id="languageBox"><label for="language">Idioma</label><input id="language" name="language" maxlength="80" value="{{ old('language',$merit?->language) }}"></div>
<div class="field" id="cBox"><label for="c">Promedio C</label><input type="number" id="c" name="c" min="0" max="80" step=".01" value="{{ old('c',$merit?->load_average) }}"></div>
<div class="field" id="cminBox"><label for="cmin">Promedio Cmin</label><input type="number" id="cmin" name="cmin" min="0" max="80" step=".01" value="{{ old('cmin',$merit?->load_min) }}"></div>
<div class="field" id="specialBox"><label><input type="checkbox" name="special" value="1" @checked(old('special',$merit?->special_load??false))> Regla especial de 14 h acreditada</label></div>
<div class="field" id="dBox"><label for="d">Promedio D de desempeño</label><input type="number" id="d" name="d" min="0" max="20" step=".01" value="{{ old('d',$merit?->performance_average) }}"></div>
</div>
<div class="field"><label for="notes">Observaciones y sustento de bonificación</label><textarea id="notes" name="notes" rows="4" maxlength="2000" style="font:inherit;width:100%;padding:10px;border:1px solid #cbd8e3;border-radius:7px">{{ old('notes',$merit?->notes) }}</textarea></div>
<h2>Documentos probatorios</h2>
<p class="muted">Solo PDF, JPG y PNG · máximo 20 MB por archivo, 60 MB por envío y 5 archivos simultáneos.</p>
<div class="field"><label for="files">{{ $merit?'Añadir evidencias':'Adjuntar evidencia' }}</label><input id="files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png" @if(!$merit) required @endif></div>
<label style="display:block;margin:14px 0"><input type="hidden" name="confirmed" value="0"><input type="checkbox" name="confirmed" value="1" @checked(old('confirmed',$merit?->confirmed??false))> He comprobado la pertinencia, fecha, entidad emisora y evidencia exigida por el Anexo 2.</label>
<label style="display:block;margin:14px 0"><input type="hidden" name="approved" value="0"><input type="checkbox" name="approved" value="1" @checked(old('approved',$merit?->bonus_confirmed??false))> He comprobado la bonificación seleccionada y su sustento, si corresponde.</label>
<button class="btn" type="submit">Guardar mérito y recalcular</button>
</form></div>
@if($merit)
<div class="card"><h2>Evidencias incorporadas</h2>@forelse($documents as $doc)
<div class="actions" style="margin:10px 0;padding-bottom:10px;border-bottom:1px solid #dce4ec"><a href="{{ route('inudi.documents.download',$doc->id) }}">{{ $doc->original_name }}</a><small>{{ number_format($doc->size_bytes/1024,1) }} KB</small><form method="POST" action="{{ route('inudi.documents.detach',$doc->id) }}" onsubmit="return confirm('¿Desvincular evidencia? El archivo original se conserva y el mérito queda pendiente de confirmación.');">@csrf @method('DELETE')<button type="submit" class="btn danger small">Desvincular</button></form></div>
@empty<p class="muted">No hay evidencias activas.</p>@endforelse</div>
@endif
<script>
const rules=@json($catalog['rules']);const rule=document.getElementById('rule'),criterion=document.getElementById('criterion');const options=Array.from(rule.options).map(o=>({value:o.value,text:o.textContent,c:o.dataset.criterion}));const initialRule=rule.value,initialBonus=@json(old('bonus',$merit?->bonus_code??'none'));
function renderChoices(c,chosen){rule.replaceChildren();for(const o of options.filter(x=>x.c===c)){const el=document.createElement('option');el.value=o.value;el.textContent=o.text;if(o.value===chosen)el.selected=true;rule.append(el);}}
function renderRule(initial=false){const r=rules[rule.value];if(!r)return;
document.getElementById('proof').textContent=r.proof;const show=(base,visible)=>{document.getElementById(base+'Box').style.display=visible?'flex':'none';};
show('qty',r.unit!=='documento');document.getElementById('unit').textContent='('+r.unit+')';show('role',r.co!==null);if(r.co===null)document.getElementById('role').value='author';
show('language',r.group==='language');show('c',r.formula==='load');show('cmin',r.formula==='load');show('special',r.formula==='load');show('d',r.formula==='performance');document.getElementById('start').required=r.parallel;
const bonus=document.getElementById('bonus');bonus.replaceChildren();for(const b of r.bonus){const o=document.createElement('option');o.value=b[0];o.textContent=b[1]+(b[2]?' (+'+b[2]+')':'');if(initial&&b[0]===initialBonus)o.selected=true;bonus.append(o);}show('bonus',r.bonus.length>1);
}
criterion.value=String(rules[initialRule].c);renderChoices(criterion.value,initialRule);renderRule(true);criterion.addEventListener('change',()=>{renderChoices(criterion.value,'');renderRule();});rule.addEventListener('change',()=>renderRule());
</script>
@endsection
