<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// INUDI - Autenticacion multiusuario
require __DIR__.'/inudi-auth.php';

// INUDI - Catalogo y motor reglamentario
require __DIR__.'/inudi-regulation.php';

// INUDI - Expediente documental
require __DIR__.'/inudi-dossier.php';

// INUDI - Reportes y exportacion
require __DIR__.'/inudi-exports.php';

require __DIR__.'/inudi-periods.php';
