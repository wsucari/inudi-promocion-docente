<?php

use App\Http\Controllers\Inudi\ExportController;
use App\Http\Middleware\InudiActiveAccount;
use App\Http\Middleware\InudiPasswordChanged;
use App\Http\Middleware\InudiTeacher;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\InudiSecurityHeaders;

Route::middleware([InudiSecurityHeaders::class,'auth',InudiActiveAccount::class,InudiPasswordChanged::class,InudiTeacher::class])->group(function(){
    Route::get('/mi-expediente/exportar',[ExportController::class,'index'])->name('inudi.exports.index');
    Route::post('/mi-expediente/exportar/{type}',[ExportController::class,'download'])
        ->where('type','pdf|xlsx|zip')->middleware('throttle:6,1')->name('inudi.exports.download');
});
