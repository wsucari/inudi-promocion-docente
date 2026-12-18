<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','INUDI Promoción Docente')</title>
<style>
:root{--nav:#17334c;--accent:#275c8c;--bg:#f4f6f9;--text:#203040;--muted:#607184;--line:#dce4ec;--green:#14694e;--red:#a12c35}*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,'Segoe UI',sans-serif;background:var(--bg);color:var(--text)}h1,h2,h3,p{margin:0}h1{font-size:27px;letter-spacing:-.5px}h2{font-size:19px}small,.muted{color:var(--muted)}a{color:var(--accent);text-decoration:none}a:hover{text-decoration:underline}button,input,select{font:inherit}button{cursor:pointer}.brand{display:flex;gap:12px;align-items:center;font-weight:750;line-height:1.25}.mark{background:#dce9f3;border-radius:9px;width:42px;height:42px;display:grid;place-items:center;color:#234f74;font-weight:800}.shell{min-height:100vh;display:grid;grid-template-columns:244px minmax(0,1fr)}.side{background:var(--nav);color:white;padding:24px 17px;display:flex;flex-direction:column;gap:24px}.side .brand{padding:6px}.side .brand small{color:#cad9e5}.side nav{display:flex;flex-direction:column;gap:6px}.side a,.side button{display:block;color:#d7e5ef;padding:10px 12px;border:0;border-radius:7px;text-align:left;background:none;font-weight:550}.side a:hover,.side button:hover{background:#2c4e68;text-decoration:none}.side nav a.active{background:#365a77;color:white}.side form{margin-top:auto}.top{display:flex;justify-content:space-between;gap:16px;align-items:center;border-bottom:1px solid var(--line);background:white;padding:16px 26px}.top strong{display:block}.top small{font-size:12px}.main{max-width:1250px;padding:27px;margin:0 auto}.auth{min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#162e45,#294d67);padding:24px}.auth .card{width:min(440px,100%);padding:32px;box-shadow:0 15px 50px #091e3b38}.auth h1{font-size:25px;margin:23px 0 4px}.card{background:white;border:1px solid var(--line);padding:20px;border-radius:11px;margin-bottom:16px}.heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}.heading p{margin-top:4px}.btn{display:inline-flex;justify-content:center;align-items:center;padding:10px 15px;background:var(--accent);border:1px solid var(--accent);color:white;border-radius:7px;font-weight:650;text-decoration:none;white-space:nowrap}.btn:hover{text-decoration:none;filter:brightness(.95)}.btn.soft{background:white;color:var(--accent);border-color:var(--line)}.btn.danger{background:white;color:var(--red);border-color:#e8c9cd}.btn.small{font-size:12px;padding:6px 9px}.btn.full{width:100%}.field{display:flex;flex-direction:column;gap:5px;margin:15px 0}.field label{font-weight:650;font-size:13px}.field input{padding:10px 12px;background:white;color:var(--text);border:1px solid #cbd8e3;border-radius:7px;min-width:0;width:100%}.field input:focus{outline:2px solid #bfd4e7;border-color:#7a9cba}.notice{background:#e7f3ec;color:var(--green);border:1px solid #c8e4d5;padding:12px 15px;border-radius:8px;margin-bottom:16px}.error{background:#fcecee;color:var(--red);border:1px solid #ebc7cc;padding:12px 15px;border-radius:8px;margin:10px 0}.error ul{margin:0;padding-left:18px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.actions form{margin:0}.table-wrap{overflow:auto}.table{width:100%;border-collapse:collapse;text-align:left;font-size:13px}.table th{background:#f4f7fa;color:var(--muted);font-weight:650}.table th,.table td{padding:12px 10px;border-bottom:1px solid var(--line);vertical-align:top}.badge{display:inline-block;border-radius:5px;background:#e9eef3;padding:3px 7px;font-size:12px}.badge.active{background:#e2f1e9;color:var(--green)}.badge.inactive{background:#fae7e7;color:var(--red)}.search{display:flex;align-items:end;gap:10px;margin:0 0 15px}.search .field{margin:0;flex:1}.auth-footer{font-size:12px;color:var(--muted);border-top:1px solid var(--line);margin-top:22px;padding-top:12px}.sub{margin:10px 0}.visually-hidden{position:absolute;clip:rect(0,0,0,0);height:1px;width:1px;overflow:hidden}.page-controls{display:flex;justify-content:space-between;align-items:center;margin-top:14px}.card p{margin-top:6px}.card h2{margin-bottom:4px}
@media(max-width:850px){.shell{grid-template-columns:1fr}.side{padding:15px;gap:10px}.side nav{flex-direction:row;overflow-x:auto}.side a,.side button{white-space:nowrap}.side form{margin-top:0}.main{padding:16px}.top{padding:12px 16px}.heading{flex-wrap:wrap}.grid{grid-template-columns:1fr}.auth .card{padding:24px}}
</style></head><body>
@auth
<div class="shell">
<aside class="side"><div class="brand"><div class="mark">IN</div><div>INUDI<br><small>Promoción Docente</small></div></div>
<nav><a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Inicio</a>
@if(auth()->user()->role === 'administrador' && !auth()->user()->must_change_password)
<a class="{{ request()->routeIs('inudi.users.*') ? 'active' : '' }}" href="{{ route('inudi.users.index') }}">Gestión de usuarios</a>
@endif
<!-- INUDI CATALOGO FASE4 -->
@if(!auth()->user()->must_change_password)
<a class="{{ request()->routeIs('inudi.regulation') ? 'active' : '' }}" href="{{ route('inudi.regulation') }}">Reglamento</a>
@if(auth()->user()->role === 'docente')
<a class="{{ request()->routeIs('inudi.period.*') ? 'active' : '' }}" href="{{ route('inudi.period.edit') }}">Mi evaluaci&#243;n</a>
@endif
<a class="{{ request()->routeIs('inudi.simulator*') ? 'active' : '' }}" href="{{ route('inudi.simulator') }}">Simulador</a>
@endif
<!-- INUDI FASE8-1 EXPEDIENTES -->
@if(auth()->user()->role === 'docente' && !auth()->user()->must_change_password)
<a class="{{ request()->routeIs('inudi.periods.*') ? 'active' : '' }}" href="{{ route('inudi.periods.index') }}">Mis expedientes</a>
@php($activeDossier=app(\App\Services\Inudi\PeriodService::class)->current(auth()->id()))
@if($activeDossier)<small style="padding:0 12px;color:#cad9e5;overflow-wrap:anywhere">{{ $activeDossier->title }}</small>@endif
@endif
<!-- INUDI EXPEDIENTE FASE5 -->
@if(auth()->user()->role === 'docente' && !auth()->user()->must_change_password)
<a class="{{ request()->routeIs('inudi.dossier','inudi.merits.*') ? 'active' : '' }}" href="{{ route('inudi.dossier') }}">Mi expediente</a>
@endif
<a class="{{ request()->routeIs('inudi.password.*') ? 'active' : '' }}" href="{{ route('inudi.password.edit') }}">Cambiar contraseña</a>
</nav><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Cerrar sesión</button></form></aside>
<div><header class="top"><div><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }} · Cuenta privada</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn soft small">Salir</button></form></header>
<main class="main">@include('inudi.messages') @yield('content')</main></div></div>
@else
<div class="auth"><div class="card"><div class="brand"><div class="mark">IN</div><div>INUDI<br><small>Promoción Docente</small></div></div>
@include('inudi.messages')
@yield('content')
<div class="auth-footer">Universidad Nacional del Altiplano de Puno<br>RR N.º 2989-2025-R-UNA · Anexo 2</div></div></div>
@endauth
</body></html>
