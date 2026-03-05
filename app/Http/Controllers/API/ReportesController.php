<?php

namespace App\Http\Controllers\API;

use DB;
use App\Models\Catalogo\CatCliente;
use App\Models\Facturacion\Cfdi;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportesController extends Controller
{
    private $sort = ['ascend', 'descend'];
    
    public function consultaFacturas(Request $request)
    {
        $clientes = null;
        $data = [];
        $catCliente = [];
        $cliente = CatCliente::where('estatus', 1)
                            ->orderBy('nombre', 'ASC')
                            ->get();
        foreach ($cliente as $item) {
            $clientes[] = [
                'text' => $item->nombre,
                'value' => $item->id_cliente
            ];
            $catCliente[$item->id_cliente] = $item->nombre;
        }
        $cfdis = Cfdi::select(DB::raw("CONCAT('F/',YEAR(cfdi.created_at), '/', MONTH(cfdi.created_at), '/', cfdi.id_cfdi) 
                                AS folio"), DB::raw("IF(cfdi.uuid != '', cfdi.uuid, 'N/D') AS folio_fiscal"), 'cfdi.id_cliente', 
                                DB::raw("CONCAT('$', FORMAT(SUM(cfdi_concepto.importe) + SUM(cfdi_concepto.traslado_iva),2,'en_US')) AS monto"), 
                                'cat_moneda.descripcion AS moneda', 
                                DB::raw("DATE_FORMAT(cfdi.created_at, '%d-%m-%Y') AS fecha"),
                                "cfdi.estatus_timbrado","cfdi.estatus_pago")
                            ->join('cat_moneda', 'cat_moneda.id_moneda', '=', 'cfdi.id_moneda')
                            ->join('cfdi_concepto', 'cfdi_concepto.id_cfdi', '=', 'cfdi.id_cfdi')
                            ->where('cfdi.tipo_comprobante', '=' ,"I")
                            ->orderBy('cfdi.created_at', 'DESC')
                            ->groupBy('cfdi.id_cfdi', 'cfdi.uuid', 'cfdi.id_cliente', 'cat_moneda.descripcion', 'cfdi.created_at', 
                                'cfdi.estatus_timbrado', 'cfdi.estatus_pago');
        if ($request->route('id_cliente') > 0) {
            $cfdis = $cfdis->where('cfdi.id_cliente', $request->route('id_cliente'));
        }
        $columns = [
            ['title' => 'Folio', 'dataIndex' => 'folio', 'key' => 'folio', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Folio Fiscal', 'dataIndex' => 'folio_fiscal', 'key' => 'folio_fiscal', 'filters' => null, 
            'sortDirections' => $this->sort], 
            ['title' => 'Cliente', 'dataIndex' => 'cliente', 'key' => 'cliente', 'sortDirections' => $this->sort, 
            'filters' => $clientes], 
            ['title' => 'Monto', 'dataIndex' => 'monto', 'key' => 'monto', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Moneda', 'dataIndex' => 'moneda', 'key' => 'moneda', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Fecha', 'dataIndex' => 'fecha', 'key' => 'fecha', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus', 'dataIndex' => 'estatus', 'key' => 'estatus', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus Pago', 'dataIndex' => 'estatus_pago', 'key' => 'estatus_pago', 'sortDirections' => $this->sort, 'filters' => null],
        ];
        if ($request->route('fecha_inicio') != "null" && $request->route('fecha_fin') != "null") {
            $fechaInicio = explode("-", $request->route('fecha_inicio'));
            $fechaInicio = $fechaInicio[2] . "-" . $fechaInicio[1] . "-" . $fechaInicio[0] . " 00:00:00";
            $fechaFin = explode("-", $request->route('fecha_fin'));
            $fechaFin = $fechaFin[2] . "-" . $fechaFin[1] . "-" . $fechaFin[0] . " 23:59:59";
            $cfdis = $cfdis->whereBetween('cfdi.created_at', [$fechaInicio, $fechaFin]);
            $cfdis = $cfdis->get();
            foreach ($cfdis as $item) {
                $data[] = [
                    'folio' => $item->folio,
                    'folio_fiscal' => $item->folio_fiscal,
                    'cliente' => $catCliente[$item->id_cliente],
                    'monto' => $item->monto,
                    'moneda' => $item->moneda,
                    'fecha' => $item->fecha,
                    'estatus' => $item->getEstatusTimbrado()['label'],
                    'estatus_pago' => $item->getEstatusPago()['label']
                ];
            }
            return response([
                'success' => true,
                'columns' => $columns,
                'data' => !empty($data) ? $data : null
            ]);
        } else {
            return response([
                'success' => false,
                'columns' => $columns,
                'data' => null
            ]);
        }
    }

    public function consultaComplementosPago(Request $request)
    {
        $clientes = null;
        $data = [];
        $catCliente = [];
        $cliente = CatCliente::where('estatus', 1)
                            ->orderBy('nombre', 'ASC')
                            ->get();
        foreach ($cliente as $item) {
            $clientes[] = [
                'text' => $item->nombre,
                'value' => $item->id_cliente
            ];
            $catCliente[$item->id_cliente] = $item->nombre;
        }
        $cfdis = Cfdi::select(DB::raw("CONCAT('CP/',YEAR(cfdi.created_at), '/', MONTH(cfdi.created_at), '/', cfdi.id_cfdi) 
                                AS folio"), DB::raw("IF(cfdi.uuid != '', cfdi.uuid, 'N/D') AS folio_fiscal"), 'cfdi.id_cliente', 
                                DB::raw("CONCAT('$', FORMAT(SUM(cfdi_complemento_pago.importe_pagado),2,'en_US')) AS monto"), 
                                'cat_moneda.descripcion AS moneda', 
                                DB::raw("DATE_FORMAT(cfdi.created_at, '%d-%m-%Y') AS fecha"),
                                "cfdi.estatus_timbrado","cfdi.estatus_pago")
                            ->join('cat_moneda', 'cat_moneda.id_moneda', '=', 'cfdi.id_moneda')
                            ->join('cfdi_complemento_pago', 'cfdi_complemento_pago.id_cfdi', '=', 'cfdi.id_cfdi')
                            ->where('cfdi.tipo_comprobante', '=' ,"P")
                            ->orderBy('cfdi.created_at', 'DESC')
                            ->groupBy('cfdi.id_cfdi', 'cfdi.uuid', 'cfdi.id_cliente', 'cat_moneda.descripcion', 'cfdi.created_at', 
                                'cfdi.estatus_timbrado', 'cfdi.estatus_pago');
        if ($request->route('id_cliente') > 0) {
            $cfdis = $cfdis->where('cfdi.id_cliente', $request->route('id_cliente'));
        }
        $columns = [
            ['title' => 'Folio', 'dataIndex' => 'folio', 'key' => 'folio', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Folio Fiscal', 'dataIndex' => 'folio_fiscal', 'key' => 'folio_fiscal', 'filters' => null, 
            'sortDirections' => $this->sort], 
            ['title' => 'Cliente', 'dataIndex' => 'cliente', 'key' => 'cliente', 'sortDirections' => $this->sort, 
            'filters' => $clientes], 
            ['title' => 'Monto Pagado', 'dataIndex' => 'monto', 'key' => 'monto', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Moneda', 'dataIndex' => 'moneda', 'key' => 'moneda', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Fecha', 'dataIndex' => 'fecha', 'key' => 'fecha', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus', 'dataIndex' => 'estatus', 'key' => 'estatus', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus Pago', 'dataIndex' => 'estatus_pago', 'key' => 'estatus_pago', 'sortDirections' => $this->sort, 'filters' => null],
        ];
        if ($request->route('fecha_inicio') != "null" && $request->route('fecha_fin') != "null") {
            $fechaInicio = explode("-", $request->route('fecha_inicio'));
            $fechaInicio = $fechaInicio[2] . "-" . $fechaInicio[1] . "-" . $fechaInicio[0] . " 00:00:00";
            $fechaFin = explode("-", $request->route('fecha_fin'));
            $fechaFin = $fechaFin[2] . "-" . $fechaFin[1] . "-" . $fechaFin[0] . " 23:59:59";
            $cfdis = $cfdis->whereBetween('cfdi.created_at', [$fechaInicio, $fechaFin]);
            $cfdis = $cfdis->get();
            foreach ($cfdis as $item) {
                $data[] = [
                    'folio' => $item->folio,
                    'folio_fiscal' => $item->folio_fiscal,
                    'cliente' => $catCliente[$item->id_cliente],
                    'monto' => $item->monto,
                    'moneda' => $item->moneda,
                    'fecha' => $item->fecha,
                    'estatus' => $item->getEstatusTimbrado()['label'],
                    'estatus_pago' => $item->getEstatusPago()['label']
                ];
            }
            return response([
                'success' => true,
                'columns' => $columns,
                'data' => !empty($data) ? $data : null
            ]);
        } else {
            return response([
                'success' => false,
                'columns' => $columns,
                'data' => null
            ]);
        }
    }

    public function consultaNotasCredito(Request $request)
    {
        $clientes = null;
        $data = [];
        $catCliente = [];
        $cliente = CatCliente::where('estatus', 1)
                            ->orderBy('nombre', 'ASC')
                            ->get();
        foreach ($cliente as $item) {
            $clientes[] = [
                'text' => $item->nombre,
                'value' => $item->id_cliente
            ];
            $catCliente[$item->id_cliente] = $item->nombre;
        }
        $cfdis = Cfdi::select(DB::raw("CONCAT('NC/',YEAR(cfdi.created_at), '/', MONTH(cfdi.created_at), '/', cfdi.id_cfdi) 
                                AS folio"), DB::raw("IF(cfdi.uuid != '', cfdi.uuid, 'N/D') AS folio_fiscal"), 'cfdi.id_cliente', 
                                DB::raw("CONCAT('$', FORMAT(SUM(cfdi_concepto.importe) + SUM(cfdi_concepto.traslado_iva),2,'en_US')) AS monto"), 
                                'cat_moneda.descripcion AS moneda', 
                                DB::raw("DATE_FORMAT(cfdi.created_at, '%d-%m-%Y') AS fecha"),
                                "cfdi.estatus_timbrado","cfdi.estatus_pago")
                            ->join('cat_moneda', 'cat_moneda.id_moneda', '=', 'cfdi.id_moneda')
                            ->join('cfdi_concepto', 'cfdi_concepto.id_cfdi', '=', 'cfdi.id_cfdi')
                            ->where('cfdi.tipo_comprobante', '=' ,"E")
                            ->orderBy('cfdi.created_at', 'DESC')
                            ->groupBy('cfdi.id_cfdi', 'cfdi.uuid', 'cfdi.id_cliente', 'cat_moneda.descripcion', 'cfdi.created_at', 
                                'cfdi.estatus_timbrado', 'cfdi.estatus_pago');
        if ($request->route('id_cliente') > 0) {
            $cfdis = $cfdis->where('cfdi.id_cliente', $request->route('id_cliente'));
        }
        $columns = [
            ['title' => 'Folio', 'dataIndex' => 'folio', 'key' => 'folio', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Folio Fiscal', 'dataIndex' => 'folio_fiscal', 'key' => 'folio_fiscal', 'filters' => null, 
            'sortDirections' => $this->sort], 
            ['title' => 'Cliente', 'dataIndex' => 'cliente', 'key' => 'cliente', 'sortDirections' => $this->sort, 
            'filters' => $clientes], 
            ['title' => 'Monto', 'dataIndex' => 'monto', 'key' => 'monto', 'sortDirections' => $this->sort, 'filters' => null], 
            ['title' => 'Moneda', 'dataIndex' => 'moneda', 'key' => 'moneda', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Fecha', 'dataIndex' => 'fecha', 'key' => 'fecha', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus', 'dataIndex' => 'estatus', 'key' => 'estatus', 'sortDirections' => $this->sort, 'filters' => null],
            ['title' => 'Estatus Pago', 'dataIndex' => 'estatus_pago', 'key' => 'estatus_pago', 'sortDirections' => $this->sort, 'filters' => null],
        ];
        if ($request->route('fecha_inicio') != "null" && $request->route('fecha_fin') != "null") {
            $fechaInicio = explode("-", $request->route('fecha_inicio'));
            $fechaInicio = $fechaInicio[2] . "-" . $fechaInicio[1] . "-" . $fechaInicio[0] . " 00:00:00";
            $fechaFin = explode("-", $request->route('fecha_fin'));
            $fechaFin = $fechaFin[2] . "-" . $fechaFin[1] . "-" . $fechaFin[0] . " 23:59:59";
            $cfdis = $cfdis->whereBetween('cfdi.created_at', [$fechaInicio, $fechaFin]);
            $cfdis = $cfdis->get();
            foreach ($cfdis as $item) {
                $data[] = [
                    'folio' => $item->folio,
                    'folio_fiscal' => $item->folio_fiscal,
                    'cliente' => $catCliente[$item->id_cliente],
                    'monto' => $item->monto,
                    'moneda' => $item->moneda,
                    'fecha' => $item->fecha,
                    'estatus' => $item->getEstatusTimbrado()['label'],
                    'estatus_pago' => $item->getEstatusPago()['label']
                ];
            }
            return response([
                'success' => true,
                'columns' => $columns,
                'data' => !empty($data) ? $data : null
            ]);
        } else {
            return response([
                'success' => false,
                'columns' => $columns,
                'data' => null
            ]);
        }
    }
}
