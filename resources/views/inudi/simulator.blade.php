@extends('inudi.layout')
@section('title','Simulador normativo')
@section('content')
@php($v=$input??[])
<div class="heading"><div><h1>Simulador de calificación</h1><p class="muted">Pruebe una regla sin agregar documentos ni sumar puntos a su expediente.</p></div><a href="{{ route('inudi.regulation') }}" class="btn soft">Consultar catálogo</a></div>
<div class="notice">Estimación hipotética: se asume evidencia y bonificación acreditadas solo para probar el motor. No es una calificación registrada ni oficial.</div>
<div class="card"><form method="POST" action="{{ route('inudi.simulator.calculate') }}">@csrf
<div class="grid">
<div class="field"><label for="sim_category">Categoría actual (simulada)</label><select name="sim_category" id="sim_category" style="padding:10px"><option value="auxiliar" @selected(old('sim_category',$v['sim_category']??$period?->category)==='auxiliar')>Auxiliar</option><option value="asociado" @selected(old('sim_category',$v['sim_category']??$period?->category)==='asociado')>Asociado</option></select></div>
<div class="field"><label for="sim_start">Inicio de la categoría</label><input type="date" name="sim_start" id="sim_start" value="{{ old('sim_start',$v['sim_start']??$period?->category_start) }}" required></div>
<div class="field"><label for="sim_end">Fin de la categoría</label><input type="date" name="sim_end" id="sim_end" value="{{ old('sim_end',$v['sim_end']??$period?->period_end) }}"></div>
<div class="field"><label for="rule">Subcriterio</label><select name="rule" id="rule" style="padding:10px;max-width:100%" required>
@foreach($catalog['rules'] as $r)
<option value="{{ $r['code'] }}" @selected(old('rule',$v['rule']??'9.1b')===$r['code'])>{{ $r['code'] }} · {{ $r['label'] }}</option>
@endforeach
</select></div>
<div class="field"><label for="date">Fecha del mérito</label><input type="date" name="date" id="date" required value="{{ old('date',$v['date']??now('America/Lima')->toDateString()) }}"></div>
<div class="field"><label for="start">Inicio de actividad (si corresponde)</label><input type="date" name="start" id="start" value="{{ old('start',$v['start']??'') }}"></div>
</div>
<p class="muted" id="proof"></p>
<div class="grid">
<div class="field" id="qtyBox"><label for="qty">Cantidad <span id="unit"></span></label><input type="number" min=".01" max="120" step=".01" name="qty" id="qty" value="{{ old('qty',$v['qty']??1) }}"></div>
<div class="field" id="roleBox"><label for="role">Autoría</label><select name="role" id="role" style="padding:10px"><option value="author" @selected(old('role',$v['role']??'author')==='author')>Autor</option><option value="co" @selected(old('role',$v['role']??'author')==='co')>Coautor</option></select></div>
<div class="field" id="bonusBox"><label for="bonus">Bonificación hipotética</label><select name="bonus" id="bonus" style="padding:10px"></select></div>
<div class="field" id="languageBox"><label for="language">Idioma</label><input name="language" id="language" maxlength="80" value="{{ old('language',$v['language']??'') }}"></div>
<div class="field" id="cBox"><label for="c">Carga promedio C</label><input type="number" name="c" id="c" min="0" max="80" step=".01" value="{{ old('c',$v['c']??'') }}"></div>
<div class="field" id="cminBox"><label for="cmin">Carga mínima Cmin</label><input type="number" name="cmin" id="cmin" min="0" max="80" step=".01" value="{{ old('cmin',$v['cmin']??'') }}"></div>
<div class="field" id="specialBox"><label><input type="checkbox" name="special" id="special" value="1" @checked(old('special',$v['special']??false))> Regla especial de 14 h acreditada</label></div>
<div class="field" id="dBox"><label for="d">Desempeño promedio D</label><input type="number" name="d" id="d" min="0" max="20" step=".01" value="{{ old('d',$v['d']??'') }}"></div>
</div><button class="btn">Calcular simulación</button></form></div>
@if($result)
@php($s=$result['results']['simulation'])
<div class="card"><h2>Resultado hipotético</h2><div class="grid"><div><small>Base</small><h2>{{ number_format($s['base'],2,',','.') }}</h2></div><div><small>Bonificación</small><h2>{{ number_format($s['bonus'],2,',','.') }}</h2></div><div><small>Bruto</small><h2>{{ number_format($s['raw'],2,',','.') }}</h2></div><div><small>Computable</small><h1>{{ number_format($s['score'],2,',','.') }} puntos</h1></div></div><p><strong>{{ $s['status'] }}</strong> {{ $s['reason'] }}</p><p class="muted">No se ha guardado ningún mérito.</p></div>
@endif
<script>
const rules=@json($catalog['rules']);const select=document.getElementById('rule');const selected=@json(old('bonus',$v['bonus']??'none'));
function updateRule(initial=false){
 const r=rules[select.value];if(!r)return;
 document.getElementById('proof').textContent=r.proof;
 const show=(base,visible)=>{document.getElementById(base+'Box').hidden=!visible;document.getElementById(base+'Box').style.display=visible?'flex':'none';};
 show('qty',r.unit!=='documento');document.getElementById('unit').textContent='('+r.unit+')';
 show('role',r.co!==null);if(r.co===null)document.getElementById('role').value='author';
 show('language',r.group==='language');show('c',r.formula==='load');show('cmin',r.formula==='load');show('special',r.formula==='load');show('d',r.formula==='performance');
 const bonus=document.getElementById('bonus');bonus.replaceChildren();
 for(const b of r.bonus){const o=document.createElement('option');o.value=b[0];o.textContent=b[1]+(b[2]?' (+'+b[2]+')':'');if(initial&&b[0]===selected)o.selected=true;bonus.append(o);}
 show('bonus',r.bonus.length>1);
}
select.addEventListener('change',()=>updateRule());updateRule(true);
</script>
@endsection
