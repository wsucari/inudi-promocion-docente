<?php

use App\Http\Controllers\Inudi\RegulationController;
use App\Http\Middleware\InudiActiveAccount;
use App\Http\Middleware\InudiPasswordChanged;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\InudiSecurityHeaders;

Route::middleware([InudiSecurityHeaders::class,'auth',InudiActiveAccount::class,InudiPasswordChanged::class])->group(function(){
    Route::get('/reglamento',[RegulationController::class,'index'])->name('inudi.regulation');
    Route::get('/mi-evaluacion',[RegulationController::class,'editPeriod'])->name('inudi.period.edit');
    Route::post('/mi-evaluacion',[RegulationController::class,'savePeriod'])->name('inudi.period.save');
    Route::get('/simulador',[RegulationController::class,'simulator'])->name('inudi.simulator');
    Route::post('/simulador',[RegulationController::class,'calculate'])->name('inudi.simulator.calculate');
});
