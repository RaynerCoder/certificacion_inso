<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OpenBcbNotificacionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


// Recibe los avisos de pago que OpenBCB envía al Sistema Certificador INSO
Route::post('/openbcb/notificaciones/pago', [OpenBcbNotificacionController::class, 'recibirNotificacionPago'])->name('openbcb.notificaciones.pago');
