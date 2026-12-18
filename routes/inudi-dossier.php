<?php

use App\Http\Controllers\Inudi\DossierController;
use App\Http\Middleware\InudiActiveAccount;
use App\Http\Middleware\InudiPasswordChanged;
use App\Http\Middleware\InudiTeacher;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\InudiSecurityHeaders;

Route::middleware([InudiSecurityHeaders::class,'auth',InudiActiveAccount::class,InudiPasswordChanged::class,InudiTeacher::class])->group(function(){
    Route::get('/mi-expediente',[DossierController::class,'index'])->name('inudi.dossier');
    Route::get('/mi-expediente/meritos/crear',[DossierController::class,'create'])->name('inudi.merits.create');
    Route::post('/mi-expediente/meritos',[DossierController::class,'store'])->middleware('throttle:10,1,inudi-upload')->name('inudi.merits.store');
    Route::get('/mi-expediente/meritos/{merit}/editar',[DossierController::class,'edit'])->whereNumber('merit')->name('inudi.merits.edit');
    Route::patch('/mi-expediente/meritos/{merit}',[DossierController::class,'update'])->whereNumber('merit')->middleware('throttle:10,1,inudi-upload')->name('inudi.merits.update');
    Route::patch('/mi-expediente/meritos/{merit}/archivo',[DossierController::class,'archive'])->whereNumber('merit')->name('inudi.merits.archive');
    Route::get('/mi-expediente/documentos/{document}',[DossierController::class,'download'])->whereNumber('document')->middleware('throttle:60,1,inudi-download')->name('inudi.documents.download');
    Route::delete('/mi-expediente/documentos/{document}',[DossierController::class,'detach'])->whereNumber('document')->name('inudi.documents.detach');
});
