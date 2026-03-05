<?php

use App\Http\Controllers\API\Calidad\DocumentoControladoController;
use App\Http\Controllers\API\Calidad\DocumentoExternoController;
use App\Http\Controllers\API\Calidad\FolderController;
use App\Http\Controllers\API\FacturacionController;
use App\Http\Controllers\API\CatalogosController;
use App\Http\Controllers\UserController;
use App\Helpers\RouteHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

RouteHelper::includeRouteFiles(__DIR__ . '/reports');

/* AUTENTICACIÓN */
Route::post('login',[UserController::class,'authUser']);

/* USUARIO */
Route::group(['prefix' => "user", 'middleware' => "auth:sanctum"], function()
{
    Route::get('get', function(Request $request)
    {
        return $request->user();
    });
});

/* CATÁLOGOS */
Route::group(['prefix' => "catalogos", 'middleware' => "auth:sanctum"], function()
{
    // Clientes *
    Route::get('clientes/all', [CatalogosController::class, 'getClientes']);
    Route::get('clientes/get', [CatalogosController::class, 'getCliente']);
    Route::post('clientes/update', [CatalogosController::class, 'updateCliente']);
    Route::post('clientes/create', [CatalogosController::class, 'saveCliente']);

    // Uso de Factura *
    Route::get('uso-factura/all', [CatalogosController::class, 'getUsoFactura']);

    // Régimenes Fiscales *
    Route::get('regimes-fiscales/all', [CatalogosController::class, 'getRegimenesFiscales']);

    // Productos o Servicios *
    Route::get('productos/all', [CatalogosController::class, 'getProductos']);

    // Unidad de medida *
    Route::get('unidad-medida/all', [CatalogosController::class, 'getUnidadMedida']);

    // Moneda *
    Route::get('moneda/all', [CatalogosController::class, 'getMonedas']);

    // Motivos Cancelación CFDI *
    Route::get('motivos-cancelacion/all', [CatalogosController::class, 'getMotivosCancelacion']);

    // Proveedores *
    Route::get('proveedores/get/all', [CatalogosController::class, 'getProveedores']);

    // Usuarios *
    Route::get('usuario/all', [UserController::class, 'getListAll']);
    Route::post('usuario/save', [UserController::class, 'save']);
    Route::get('usuario/get', [UserController::class, 'get']);
    Route::post('usuario/update', [UserController::class, 'update']);
    Route::post('usuario/delete', [UserController::class, 'delete']);

    // Roles *
    Route::get('rol/all', [CatalogosController::class, 'getRoles']);

    // Tiempo de Retención *
    Route::get('tiempo-retencion/all', [CatalogosController::class, 'getTiempoRetencion']);

    // Almacenes *
    Route::get('almacenes/all', [CatalogosController::class, 'getAlmacenes']);

});

/* FACTURACIÓN */
Route::group(['prefix' => "facturacion", 'middleware' => "auth:sanctum"], function()
{
    Route::post('create', [FacturacionController::class, 'create']);
    Route::get('list/current/{tipo_comprobante}', [FacturacionController::class, 'list']);
    Route::post('list/timbrar', [FacturacionController::class, 'timbrar']);
    Route::post('cancelar', [FacturacionController::class, 'cancelar']);
    Route::post('cancelar/cfdi', [FacturacionController::class, 'cancelCFDI']);
    Route::get('list/cancel', [FacturacionController::class, 'listCancel']);
    Route::get('folios/list', [FacturacionController::class, 'listFolios']);
    Route::get('facturas/list/{sel_cliente}', [FacturacionController::class, 'listCFDIs']);;
    Route::post('complemento-pago/list/timbrar', [FacturacionController::class, 'timbrarComplementoPago']);
});

/* CALIDAD */
Route::group(['prefix' => "calidad", 'middleware' => "auth:sanctum"], function()
{
/*Route::group(['prefix' => "calidad"], function()
{*/
    /* Folders */
    Route::get('folder/list', [FolderController::class, 'list']);
    Route::post('folder/create', [FolderController::class, 'create']);
    Route::get('folder/get', [FolderController::class, 'get']);
    Route::post('folder/update', [FolderController::class, 'update']);
    Route::delete('folder/delete', [FolderController::class, 'destroy']);

    /* Documentos Controlados */
    Route::group(['prefix' => "docs/control"], function()
    {
        Route::get('list/folder/{id_folder}', [DocumentoControladoController::class, 'list']);
        Route::get('get', [DocumentoControladoController::class, 'get']);
        Route::post('create', [DocumentoControladoController::class, 'create']);
        Route::post('version/create', [DocumentoControladoController::class, 'createVersion']);
        Route::post('version/upload', [DocumentoControladoController::class, 'uploadFile']);
        Route::delete('delete', [DocumentoControladoController::class, 'delete']);
    });

    /* Documentos Externos */
    Route::group(['prefix' => "docs/externo"], function()
    {
        Route::get('all', [DocumentoExternoController::class, 'index']);
        Route::post('create', [DocumentoExternoController::class, 'create']);
        Route::get('get/{id}', [DocumentoExternoController::class, 'show']);
        Route::delete('delete/{id}', [DocumentoExternoController::class, 'destroy']);
    });

    /* Revisión y Aprobación Documentos Controlados */
    Route::post('docs/revision/set', [DocumentoControladoController::class, 'setRevision']);
    Route::post('docs/aprobacion/set', [DocumentoControladoController::class, 'setAprobacion']);
});