<?php

namespace App\Http\Controllers\API\Calidad;

use Auth;
use App\Exports\ExportExcel;
use App\Exports\ExportExcelComplementosPago;
use App\Exports\ExportExcelNotas;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportReportsFacturas(Request $request)
    {
        return Excel::download(new ExportExcel($request->route('idCliente'),$request->route('fechaInicio'),
            $request->route('fechaFin')), "reporte-facturas-" . date('d-m-Y') . ".xlsx");
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportReportsNotasCredito(Request $request)
    {
        return Excel::download(new ExportExcelNotas($request->route('idCliente'),$request->route('fechaInicio'),
            $request->route('fechaFin')), "reporte-notas-credito-" . date('d-m-Y') . ".xlsx");
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportReportsComplementoPago(Request $request)
    {
        return Excel::download(new ExportExcelComplementosPago($request->route('idCliente'),$request->route('fechaInicio'),
            $request->route('fechaFin')), "reporte-complementos-pago-" . date('d-m-Y') . ".xlsx");
    }
}
