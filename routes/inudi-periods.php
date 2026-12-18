<?php
use App\Http\Controllers\Inudi\PeriodController;
use App\Http\Middleware\InudiActiveAccount;
use App\Http\Middleware\InudiPasswordChanged;
use App\Http\Middleware\InudiTeacher;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\InudiSecurityHeaders;

Route::middleware([InudiSecurityHeaders::class,'auth',InudiActiveAccount::class,InudiPasswordChanged::class,InudiTeacher::class])->group(function(){
    Route::get('/expedientes',[PeriodController::class,'index'])->name('inudi.periods.index');
    Route::post('/expedientes',[PeriodController::class,'store'])->name('inudi.periods.store');
    Route::post('/expedientes/{period}/seleccionar',[PeriodController::class,'select'])->whereNumber('period')->name('inudi.periods.select');
    Route::patch('/expedientes/{period}/nombre',[PeriodController::class,'rename'])->whereNumber('period')->name('inudi.periods.rename');
    Route::patch('/expedientes/{period}/archivo',[PeriodController::class,'archive'])->whereNumber('period')->name('inudi.periods.archive');
});
