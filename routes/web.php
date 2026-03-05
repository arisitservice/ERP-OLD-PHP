<?php

use App\Http\Controllers\API\Calidad\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function ()
{
    return view('welcome');
});

Route::get("export/docs/pdf/{idFolder}", [ExportController::class, 'exportDocsControlPdf']);
Route::get("export/docs/excel/{idFolder}", [ExportController::class, 'exportDocsControlExcel']);
Route::get('export/reports/complementos-pago/cliente/{idCliente}/fechas/{fechaInicio}/{fechaFin}', 
    [ExportController::class, 'exportReportsComplementoPago']);
Route::get('export/reports/notas-credito/cliente/{idCliente}/fechas/{fechaInicio}/{fechaFin}', 
    [ExportController::class, 'exportReportsNotasCredito']);
Route::get('export/reports/facturas/cliente/{idCliente}/fechas/{fechaInicio}/{fechaFin}', 
    [ExportController::class, 'exportReportsFacturas']);

