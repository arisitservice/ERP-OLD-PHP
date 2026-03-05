<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\ReportesController;

Route::middleware('auth:sanctum')
->prefix('reports')
->group(function()
{
    Route::get('complementos-pago/{id_cliente}/{fecha_inicio}/{fecha_fin}/get', [ReportesController::class, 'consultaComplementosPago']);
    Route::get('notas-credito/{id_cliente}/{fecha_inicio}/{fecha_fin}/get', [ReportesController::class, 'consultaNotasCredito']);
    Route::get('facturas/{id_cliente}/{fecha_inicio}/{fecha_fin}/get', [ReportesController::class, 'consultaFacturas']);
});