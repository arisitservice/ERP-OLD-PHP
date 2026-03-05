<?php

namespace App\Http\Controllers\API;

use Auth;
use DB;
use ErrorException;
use Exception;
use Http;
use SoapClient;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Catalogo\CatProductoServ;
use App\Models\Catalogo\CatUnidadMedida;
use App\Models\Facturacion\ComplementoPago;
use App\Models\Facturacion\Cfdi;
use App\Models\Facturacion\CfdiConcepto;
use App\Models\Facturacion\ServicioRespuesta;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FacturacionController extends Controller
{
    private $folderPathPdf = "facturacion/facturas/pdf/";
    private $folderPathXml = "facturacion/facturas/xml/";
    private $folderPathCompPdf = "facturacion/complementos-pagos/pdf/";
    private $folderPathCompXml = "facturacion/complementos-pagos/xml/";
    
    /**
     * Obtiene los registros de CFDI del tipo de comprobante solicitado.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function list(Request $request) : \Illuminate\Http\Response
    {
        try {
            $items = [];
            $cfdi = Cfdi::where('estatus', '<>', 9)
                        ->orderBy('created_at', 'DESC');
            if (!is_null($request->route('tipo_comprobante'))) {
                $cfdi = $cfdi->where('tipo_comprobante', $request->route('tipo_comprobante'));
            }
            $cfdi = $cfdi->get();
            if ($cfdi->count() > 0) {
                foreach ($cfdi as $doc) {
                    $conceptos = [];
                    $total = 0;
                    $cfdiConcepto = CfdiConcepto::where('id_cfdi', $doc->id_cfdi)
                                                ->get();
                    if ($cfdiConcepto->count() > 0) {
                        foreach ($cfdiConcepto as $concepto) {
                            $conceptos[] = [
                                'id_concepto' => $concepto->id_concepto,
                                'descripcion' => $concepto->descripcion,
                                'id_servicio' => $concepto->id_servicio,
                                'id_unidad_medida' => $concepto->id_unidad_medida,
                                'cantidad' => number_format($concepto->cantidad, 2),
                                'valor_unitario' => number_format($concepto->valor_unitario, 2),
                                'importe' => number_format($concepto->importe, 2),
                                'descuento' => number_format($concepto->descuento, 2),
                                'traslado_iva' => number_format($concepto->traslado_iva, 2),
                                'retencion_iva' => number_format($concepto->retencion_iva, 2),
                                'retencion_isr' => number_format($concepto->retencion_isr, 2),
                                'num_identificacion' => $concepto->num_identificacion
                            ];
                            $total = $total + $concepto->importe + $concepto->traslado_iva + $concepto->retencion_isr + 
                            $concepto->retencion_iva - $concepto->descuento; 
                        }
                    }
                    $docRelacion = Cfdi::select('created_at', 'id_cfdi', 'uuid')
                                        ->where('id_cfdi', $doc->id_factura_relacion)
                                        ->first();
                    $docRelacionado = !is_null($docRelacion) ? $docRelacion->uuid : "";
                    $prefijo = match ($request->route('tipo_comprobante')) {
                        'I' => Cfdi::PREFIX_CFDI,
                        'E' => Cfdi::PREFIX_NC,
                        'P' => Cfdi::PREFIX_CP
                    };
                    $pagos = ComplementoPago::where('id_cfdi', $doc->id_cfdi);
                    if (!is_null($pagos->get())) {
                        foreach ($pagos->get() as $pago) {
                            $total = $total + $pago->importe_pagado;
                        }
                    }
                    $items[] = [
                        'facturas' => [
                            'folio' => $prefijo . "/" . Carbon::parse($doc->created_at)->format('Y') . "/" . 
                            Carbon::parse($doc->created_at)->format('m') . "/" . $doc->id_cfdi,
                            'doc_relacionado' => $docRelacionado,
                            'id_cfdi' => $doc->id_cfdi,
                            'folio_fiscal' => $doc->uuid,
                            'cliente_destino' => $doc->Cliente->Fiscales,
                            'regimen_fiscal' => $doc->ClienteDetalle->RegimenFiscal,
                            'uso_factura' => $doc->UsoFactura,
                            'moneda' => $doc->Moneda,
                            'forma_pago' => $doc->formaPago(),
                            'metodo_pago' => $doc->metodoPago(),
                            'total' => number_format($total, 2, '.', ''),
                            'archivo_pdf' => Storage::disk('public')->url(match($request->route('tipo_comprobante')) {
                                'I' => $this->folderPathPdf,
                                'P' => $this->folderPathCompPdf,
                                'E' => $this->folderPathPdf
                            } . $doc->id_cfdi . ".pdf"),
                            'archivo_xml' => Storage::disk('public')->url(match($request->route('tipo_comprobante')) {
                                'I' => $this->folderPathXml,
                                'P' => $this->folderPathCompXml,
                                'E' => $this->folderPathXml
                            } . $doc->id_cfdi . ".xml"),
                            'fecha_factura' => $doc->fechaFactura(),
                            'estatus' => $doc->getEstatus(),
                            'estatus_timbrado' => $doc->getEstatusTimbrado(),
                            'estatus_pago' => $doc->getEstatusPago(),
                            'num_parcialidad' => !is_null($pagos->first()) ? $pagos->first()->num_parcialidad : "",
                            'importe_pagado' => !is_null($pagos->first()) ? $pagos->first()->importe_pagado : "",
                            'conceptos' => $conceptos
                        ]
                    ];
                }
                return response([
                    'success' => true,
                    'data' => $items
                ]);
            } else {
                throw new Exception("No se encontraron registros de este tipo de comprobante.");
            }
        } catch (Exception $e) {
            return response([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene registros de CFDI cancelados.
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
    public function listCancel() : \Illuminate\Http\Response
    {
        $items = [];
        $cfdis = Cfdi::where('estatus', '=', 9)
                    ->orderBy('created_at', 'DESC')
                    ->get();
        foreach ($cfdis as $doc) {
            $total = 0;
            $cfdiConcepto = CfdiConcepto::where('id_cfdi', $doc->id_cfdi)
                                        ->get();
            foreach ($cfdiConcepto as $concepto) {
                $total = $total + $concepto->importe + $concepto->traslado_iva + $concepto->retencion_isr + 
                $concepto->retencion_iva - $concepto->descuento; 
            }
            $prefijo = match ($doc->tipo_comprobante) {
                'I' => Cfdi::PREFIX_CFDI,
                'E' => Cfdi::PREFIX_NC,
                'P' => Cfdi::PREFIX_CP
            };
            $items[] = [
                'factura' => [
                    'folio' => $prefijo . "/" . Carbon::parse($doc->created_at)->format('Y') . "/" . 
                    Carbon::parse($doc->created_at)->format('m') . "/" . $doc->id_cfdi,
                    'tipo_comprobante' => match ($doc->tipo_comprobante) {
                        'I' => Cfdi::TIPO_CFDI,
                        'E' => Cfdi::TIPO_NC,
                        'P' => Cfdi::TIPO_CP
                    },
                    'id_cfdi' => $doc->id_cfdi,
                    'moneda' => $doc->Moneda,
                    'uuid' => $doc->uuid,
                    'rfc_destino' => $doc->rfc_destino,
                    'id_cliente' => $doc->Cliente->Fiscales,
                    'total' => number_format($total, 2, '.', '')
                ]
            ];
        }
        return response([
            'success' => true,
            'data' => $items
        ]);
    }

    /**
     * Almacena registro de un CFDI de Ingreso, Egreso (Nota de Crédito), Pago (Complemento de Pago).
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request) : \Illuminate\Http\Response
    {
        $result = DB::transaction(function () use ($request)
        {
            try {
                $values = match ($request->input('tipo_comprobante')) {
                    'I' => [
                        'conceptos' => "required"
                    ],
                    'E' => [
                        'doc_relacionado' => "required"
                    ],
                    'P' => [
                        'id_cfdi' => "required"
                    ],
                    null => [
                        'conceptos' => "required"
                    ]
                };
                $messages = [
                    'required' => "El campo :attribute es obligatorio.",
                    'not_in'   => "Debe seleccionar un :attribute"
                ];
                $attributes = [
                    'conceptos' => "Conceptos",
                    'id_cfdi' => "ID CFDI",
                    'doc_relacionado' => "Factura Relacionada"
                ];
                $validator = Validator::make($request->all(), $values, $messages, $attributes);
                if (!$validator->fails()) {
                    $cfdi = Cfdi::create([
                        'tipo_comprobante' => !is_null($request->input('tipo_comprobante')) ? $request->input('tipo_comprobante') : "I",
                        'id_factura_relacion' => !is_null($request->input('doc_relacionado')) ? $request->input('doc_relacionado') : null,
                        'id_cliente' => $request->input('sel_cliente'),
                        'id_uso_cfdi' => !is_null($request->input('tipo_comprobante')) 
                        && $request->input('tipo_comprobante') == "P" ? 2 : $request->input('sel_uso_factura'),
                        'id_moneda' => $request->input('sel_moneda'),
                        'tipo_cambio' => $request->input('sel_moneda') != 1 ? 
                            number_format($request->input('tipo_cambio'), 4) : 1,
                        'id_medio_pago' => $request->input('sel_metodo_pago') == "PPD" ? 
                            99 : $request->input('sel_forma_pago'),
                        'metodo_pago' => !is_null($request->input('tipo_comprobante')) 
                        && $request->input('tipo_comprobante') == "P" ? "PUE" : $request->input('sel_metodo_pago'),
                        'id_moneda' => $request->input('sel_moneda'),
                        'objeto_impuesto' => $request->input('sel_moneda') == 1 ? ($request->input('iva_cobrado_tasa') ? 2 : 1) : 1,
                        'estatus' => 1,
                        'estatus_timbrado' => 0,
                        'estatus_pago' => 0,
                        'notas' => $request->input('notas'),
                        'created_by' => Auth::user()->id,
                        'created_at' => Carbon::now()
                    ]);
                    if ($cfdi) {
                        if (!empty($request->input('conceptos'))) {
                            foreach ($request->input('conceptos') as $concepto) {
                                if (!is_null($request->input('tipo_comprobante')) && $request->input('tipo_comprobante') == "E") {
                                    $concepto = CfdiConcepto::create([
                                        'id_cfdi' => $cfdi->id_cfdi,
                                        'descripcion' => $concepto['descripcion'],
                                        'id_servicio' => CatProductoServ::where('clave_sat', Cfdi::CLAVE_SERV_FACT_SAT)->first()->id_producto,
                                        'id_unidad_medida' => CatUnidadMedida::where('clave_sat', Cfdi::CLAVE_UNIDAD_ACT_SAT)->first()->id_unidad,
                                        'cantidad' => $concepto['cantidad'],
                                        'valor_unitario' => $concepto['valor_unitario'],
                                        'importe' => $concepto['valor_unitario'] * $concepto['cantidad'],
                                        'traslado_iva' => 0.00,
                                        'estatus' => 1,
                                        'created_by' => Auth::user()->id,
                                        'created_at' => Carbon::now()
                                    ]);
                                } else {
                                    $concepto = CfdiConcepto::create([
                                        'id_cfdi' => $cfdi->id_cfdi,
                                        'descripcion' => $concepto['descripcion'],
                                        'id_servicio' => $concepto['id_servicio'],
                                        'id_unidad_medida' => $concepto['id_unidad_medida'],
                                        'cantidad' => $concepto['cantidad'],
                                        'valor_unitario' => $concepto['valor_unitario'],
                                        'importe' => $concepto['valor_unitario'] * $concepto['cantidad'],
                                        'traslado_iva' => $request->input('iva_cobrado_exento') ? 0.00 : 
                                        ($request->input('iva_cobrado_tasa') ? (($concepto['valor_unitario'] * 
                                        $concepto['cantidad']) * .16) : 0.00),
                                        'estatus' => 1,
                                        'created_by' => Auth::user()->id,
                                        'created_at' => Carbon::now()
                                    ]);
                                }
                            }
                        }
                        // Crea el pago en caso de serlo.
                        if ($request->input('tipo_comprobante') == "P") {
                            foreach ($request->input('pagos') as $item) {
                                $fecha = explode("/", $item['fecha_pago']);
                                ComplementoPago::create([
                                    'id_cfdi' => $cfdi->id_cfdi,
                                    'id_factura_relacion' => $item['id_cfdi'],
                                    'id_forma_pago' => $item['forma_pago'],
                                    'id_moneda' => $request->input('sel_moneda'),
                                    'tipo_cambio' => $request->input('tipo_cambio') != "" ? 
                                    $request->input('tipo_cambio') : 1,
                                    'fecha_pago' => $fecha[2] . "-" . $fecha[1] . "-" . $fecha[0] . " 00:00:00",
                                    'num_operacion' => $item['num_operacion'],
                                    'objeto_impuesto' => $item['objeto_impuesto'] ? 2 : 1,
                                    'serie' => $item['serie'],
                                    'equivalencia' => $item['equivalencia'],
                                    'num_parcialidad' => $item['num_parcialidad'] == 1 ? 1 : $item['num_parcialidad'],
                                    'importe_saldo_anterior' => $item['importe_saldo_anterior'],
                                    'importe_pagado' => $item['importe_pagado'],
                                    'importe_pagado_insoluto' => $item['importe_saldo_insoluto'] != null ? 
                                    $item['importe_saldo_insoluto'] : 0,
                                    'estatus' => 1,
                                    'created_by' => Auth::user()->id,
                                    'created_at' => Carbon::now()
                                ]);
                            }
                        }
                        DB::commit();
                        return response([
                            'success' => true,
                            'message' => "Se almacenó correctamente el CFDI."
                        ]);
                    } else {
                        throw new ErrorException("Ocurrió al intentar almacenar el CFDI.");
                    }
                } else {
                    throw new Exception("Son requeridos los siguientes campos." . implode(",", 
                    $validator->errors()->all()));
                }
            } catch (ErrorException $e) {
                DB::rollback();
                return response([
                    'success' => false,
                    'type'    => "error",
                    'message' => "Error: " . $e->getMessage()
                ]);

            } catch (Exception $e) {
                DB::rollback();
                return response([
                    'success' => false,
                    'type'    => "warning",
                    'message' => $e->getMessage()
                ]);
            }
        });
        return $result;
    }

    /**
     * Obtiene el registro de un CFDI.
     * 
     * @access public
     * @param integer $idCFDI
     * @return array
     */
    public function get($idCFDI) : array
    {
        $total = 0;
        $subtotal = 0;
        $cfdi = [];
        $doc = Cfdi::where('id_cfdi', $idCFDI)
                    ->first();
        $cfdi['cfdi'] = [
            'id_cfdi' => $doc->id_cfdi,
            'tipo_comprobante' => $doc->tipo_comprobante,
            'serie' => match ($doc->tipo_comprobante) {
                'I' => Cfdi::PREFIX_CFDI,
                'E' => Cfdi::PREFIX_NC,
                'P' => Cfdi::PREFIX_CP
            } . "/" . Carbon::parse($doc->created_at)->format('Y') . "/" . Carbon::parse($doc->created_at)->format('m') . "/",
            'relacionado' => !is_null($doc->id_factura_relacion) ? Cfdi::findOrFail($doc->id_factura_relacion)->uuid : "",
            'uuid' => $doc->uuid,
            'rfc_destino' => $doc->rfc_destino,
            'cliente' => $doc->Cliente->Fiscales,
            'uso_factura' => $doc->UsoFactura,
            'regimen_fiscal' => $doc->Cliente->Fiscales->RegimenFiscal,
            'forma_pago' => $doc->formaPago(),
            'moneda' => $doc->Moneda,
            'tipo_cambio' => $doc->tipo_cambio == 1 ? intval($doc->tipo_cambio) : number_format($doc->tipo_cambio, 6, 
            '.', ''),
            'notas' => $doc->notas,
            'objeto_impuesto' => str_pad($doc->objeto_impuesto, 2, "0", STR_PAD_LEFT),
            'metodo_pago' => $doc->metodoPago(),
            'estatus' => $doc->getEstatus(),
            'estatus_timbrado' => $doc->getEstatusTimbrado(),
            'fecha_alta' => $doc->formatFecha()
        ];
        $cfdiConcepto = CfdiConcepto::where('id_cfdi', $idCFDI)
                                    ->get();
        if ($cfdiConcepto->count() > 0) {
            foreach ($cfdiConcepto as $concepto) {
                $cfdi['conceptos'][] = [
                    'id_concepto'        => $concepto->id_concepto,
                    'descripcion'        => $concepto->descripcion,
                    'servicio'           => $concepto->Producto,
                    'unidad_medida'      => $concepto->UnidadMedida,
                    'cantidad'           => $concepto->cantidad,
                    'valor_unitario'     => $concepto->valor_unitario,
                    'importe'            => $concepto->importe,
                    'descuento'          => $concepto->descuento,
                    'traslado_iva'       => $concepto->traslado_iva,
                    'retencion_iva'      => $concepto->retencion_iva,
                    'retencion_isr'      => $concepto->retencion_isr,
                    'num_identificacion' => $concepto->num_identificacion
                ];
                $subtotal = $subtotal + $concepto->importe;
                $total = $total + $concepto->importe + $concepto->traslado_iva;
            }
        } else {
            $cfdi['conceptos'] = [];
        }
        $cfdi['cfdi']['subtotal'] = $subtotal;
        $cfdi['cfdi']['total'] = $total;
        return $cfdi;
    }

    /**
     * Obtiene el registro del complemento de pago.
     * 
     * @access public
     * @param integer $idCfdi
     * @return array
     */
    public function getComplementoPago($idCfdi)
    {
        try {
            $res = [];
            $pagos = [];
            $montoTotalPagos = 0;
            $cfdi = Cfdi::where('id_cfdi', $idCfdi)
                        ->first();
            if (!is_null($cfdi)) {
                $complementos = ComplementoPago::where('id_cfdi', $idCfdi)
                                                ->get();
                if (!is_null($complementos)) {
                    $res['cfdi'] = [
                        'fecha_alta' => Carbon::parse($cfdi->created_at)->format('Y-m-d\TH:i:s'),
                        'serie_comp' => "CP" . Carbon::parse($cfdi->created_at)->format('Y') . 
                        Carbon::parse($cfdi->created_at)->format('m'),
                        'folio' => $cfdi->id_cfdi,
                        'moneda' => $cfdi->Moneda,
                        'forma_pago' => str_pad($cfdi->id_forma_pago, 2, "0", STR_PAD_LEFT),
                        'tipo_cambio' => number_format($cfdi->tipo_cambio, 6, '.', ''),
                        'objeto_impuesto' => str_pad($cfdi->objeto_impuesto, 2, "0", STR_PAD_LEFT),
                        'uso_factura' => $cfdi->UsoFactura,
                        'regimen_fiscal' => $cfdi->Cliente->Fiscales->RegimenFiscal,
                        'estatus' => $cfdi->estatus
                    ];
                    $res['cliente'] = $cfdi->Cliente->Fiscales;
                    $totalTrasladoBaseIva = 0;
                    $totalTrasladoImpuestoIva = 0;
                    $montoTotalTrasladoBaseIva = 0;
                    $montoTotalTrasladoImpuestoIva = 0;
                    foreach ($complementos as $comp) {
                        if ($comp->id_moneda == $cfdi->Moneda->id_moneda) {
                            $equivalenciaDr = 1;
                            if ($comp->objeto_impuesto == "02") {
                                $baseDr = $comp->importe_pagado / (1 + 0.160000);
                                $importeDr = $baseDr * 0.160000;
                                $totalTrasladoBaseIva = round(($baseDr / $equivalenciaDr) * $comp->tipo_cambio,2);
                                $totalTrasladoImpuestoIva = round($importeDr / $equivalenciaDr, 2) * $comp->tipo_cambio;
                                $montoTotalTrasladoBaseIva = $montoTotalTrasladoBaseIva + $totalTrasladoBaseIva;
                                $montoTotalTrasladoImpuestoIva = $montoTotalTrasladoImpuestoIva + $totalTrasladoImpuestoIva;
                                $montoTotalPagos = $montoTotalPagos + $totalTrasladoBaseIva + $totalTrasladoImpuestoIva;
                            } else {
                                $baseDr = $comp->importe_pagado / 1;
                                $importeDr = $baseDr * 1;
                                $totalTrasladoBaseIva = round(($baseDr / $equivalenciaDr) * $comp->tipo_cambio,2);
                                $totalTrasladoImpuestoIva = 0;
                                $montoTotalTrasladoBaseIva = $montoTotalTrasladoBaseIva + $totalTrasladoBaseIva;
                                $montoTotalTrasladoImpuestoIva = $montoTotalTrasladoImpuestoIva + $totalTrasladoImpuestoIva;
                                $montoTotalPagos = $montoTotalPagos + $totalTrasladoBaseIva + $totalTrasladoImpuestoIva;
                            }
                        } else {
                            $equivalenciaDr = round((1 / $comp->tipo_cambio), 6);
                            if ($comp->objeto_impuesto == "02") {
                                $baseDr = $comp->importe_pagado / (1 + 0.160000);
                                $importeDr = $baseDr * 0.160000;
                                $totalTrasladoBaseIva = round(($baseDr / $equivalenciaDr) * $comp->tipo_cambio,2);
                                $totalTrasladoImpuestoIva = round($importeDr / $equivalenciaDr, 2) * $comp->tipo_cambio;
                                $montoTotalTrasladoBaseIva = $montoTotalTrasladoBaseIva + $totalTrasladoBaseIva;
                                $montoTotalTrasladoImpuestoIva = $montoTotalTrasladoImpuestoIva + $totalTrasladoImpuestoIva;
                                $montoTotalPagos = $montoTotalPagos + $totalTrasladoBaseIva + $totalTrasladoImpuestoIva;
                            } else {
                                $baseDr = $comp->importe_pagado / 1;
                                $importeDr = $baseDr * 1;
                                $totalTrasladoBaseIva = round(($baseDr / $equivalenciaDr) * $comp->tipo_cambio,2);
                                $totalTrasladoImpuestoIva = 0;
                                $montoTotalTrasladoBaseIva = $montoTotalTrasladoBaseIva + $totalTrasladoBaseIva;
                                $montoTotalTrasladoImpuestoIva = $montoTotalTrasladoImpuestoIva + $totalTrasladoImpuestoIva;
                                $montoTotalPagos = $montoTotalPagos + $totalTrasladoBaseIva + $totalTrasladoImpuestoIva;
                            }
                        }
                        $docRelacionado = Cfdi::findOrFail($comp->id_factura_relacion);
                        $pagos[] = [
                            'fecha_pago' => Carbon::parse($comp->fecha_pago)->format('Y-m-d\TH:i:s'),
                            'folio' => "FA" . $docRelacionado->id_cfdi,
                            'uuid' => Cfdi::findOrFail($comp->id_factura_relacion)->uuid,
                            'cfdi_relacion' => $comp->id_factura_relacion,
                            'objeto_impuesto' => str_pad($comp->objeto_impuesto, 2, "0", STR_PAD_LEFT),
                            'serie_p' => $comp->serie,
                            'num_parcialidad' => $comp->num_parcialidad,
                            'moneda' => $comp->Moneda,
                            'forma_pago' => str_pad($comp->id_forma_pago, 2, "0", STR_PAD_LEFT),
                            'tipo_cambio' => intval($comp->tipo_cambio) == 1 ? 1 : 
                            number_format($comp->tipo_cambio, 6, '.', ''),
                            'monto' => number_format($comp->importe_pagado, 2, '.', ''),
                            'importe_pagado' => $comp->importe_pagado,
                            'importe_saldo_anterior' => $comp->importe_saldo_anterior,
                            'importe_saldo_insoluto' => 
                            number_format(($comp->importe_saldo_anterior - $comp->importe_pagado), 2, '.', ''),
                            'equivalencia_dr' => $equivalenciaDr,
                            'base_dr' => number_format($baseDr, 2, '.', ''),
                            'importe_dr' => number_format($importeDr, 2, '.', ''),
                            'base_p' => number_format(round(($baseDr / $equivalenciaDr), 2), 2, '.', ''),
                            'importe_p' => number_format(round(($importeDr / $equivalenciaDr), 2), 2, '.', ''),
                        ];
                        $res['cfdi']['objeto_impuesto'] = str_pad($comp->objeto_impuesto, 2, "0", STR_PAD_LEFT);
                    }
                    $res['cfdi']['total_traslado_base_iva'] = number_format($montoTotalTrasladoBaseIva, 2, '.', '');
                    $res['cfdi']['total_traslado_impuesto_iva'] = number_format($montoTotalTrasladoImpuestoIva, 2, '.', '');
                    $res['cfdi']['monto_total_pagos'] = number_format($montoTotalPagos, 2, '.', '');
                    $res['pagos'] = $pagos;
                }
                return $res;
            } else {
                throw new Exception("No se encontró el CFDI solicitado.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Se envía petición a SERES para el timbrado del CFDI.
     *  
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return
     */
    public function timbrar(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),
                [
                    'id_cfdi' => "required"
                ],
                [
                    'required' => "El campo :attribute es obligatorio.",
                ],
                [
                    'id_cfdi' => "ID CFDI"
                ]
            );
            if (!$validator->fails()) {
                $cfdi = $this->get($request->input('id_cfdi'));
                if ($cfdi['cfdi']['estatus_timbrado']['value'] < 2) {
                    //return view('facturacion.factura', ['factura' => $cfdi]);
                    $xml = new \SimpleXMLElement('
                    <soap:Envelope xmlns:get="http://ws.seres.com/wsdl/20150301/GetCFDi/" xmlns:soap="http://www.w3.org/2003/05/soap-envelope">
                       <soap:Header>
                          <wsse:Security xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd" xmlns:wsu="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-utility-1.0.xsd">
                             <wsse:UsernameToken>
                                <wsse:Username>ws.AVI040607MF6</wsse:Username>
                                <wsse:Password>Nwa3ns9v</wsse:Password>
                             </wsse:UsernameToken>
                          </wsse:Security>
                       </soap:Header>
                       <soap:Body>
                          <get:publishDocument>
                             <parameters>
                                <EFacturaService>MX</EFacturaService>
                                <TaxIdentification>
                                   <TaxIdCountry>MX</TaxIdCountry>
                                   <TaxIdNumber>AVI040607MF6</TaxIdNumber>
                                </TaxIdentification>
                                <InputFile>' . base64_encode(view('facturacion.factura', ['factura' => $cfdi])->render()) . 
                                '</InputFile>
                                <PDFFile>S</PDFFile>
                             </parameters>
                          </get:publishDocument>
                       </soap:Body>
                    </soap:Envelope>');
                    // Se limpia el XML para poder enviarse por SOAP *
                    $dom = dom_import_simplexml($xml);
                    $cleanXML = preg_replace('/xmlns[^=]*="[a-z]*"/i', '',
                    $dom->ownerDocument->saveXML($dom->ownerDocument->documentElement));
                    $client = new Client();
                    $response = $client->post(env('URL_SERES_GET'), [
                        'headers' => [
                          'Content-Type' => 'text/xml'
                        ],
                        'body' => $cleanXML
                    ]);
                    // Se recibe la respuesta del WSDL *
                    $xml = new \SimpleXMLElement(preg_replace("/(<\/?)(\w+):([^>]*>)/", "$1$2$3", 
                        $response->getBody()->getContents()));
                    $body = $xml->xpath('//SBody')[0];
                    $array = json_decode(json_encode((array)$body), true);
                    $result = $array['ns2publishDocumentResponse']['parameters'];
                    $respuesta = ServicioRespuesta::create([
                                                    'id_cfdi' => $request->input('id_cfdi'),
                                                    'tipo_comprobante' => "I",
                                                    'action' => "getCFDI",
                                                    'respuesta' => $result['ResultCode'],
                                                    'mensaje' => $result['ResultMessage'],
                                                    'created_by' => Auth::user()->id,
                                                    'created_at' => Carbon::now()
                                                ]);
                    if (!$result['ResultCode'] != 1) {
                        if (isset($result['OutputFile'])) {
                            $fs = Storage::disk('public');
                            $resPdf = $fs->put($this->folderPathPdf . $request->input('id_cfdi') . ".pdf", 
                                base64_decode($result['OutputPDFFile']));
                            $resXml = $fs->put($this->folderPathXml . $request->input('id_cfdi') . ".xml", 
                                base64_decode($result['OutputFile']));
                            if (!$resPdf) {
                                throw new ErrorException("Ocurrió al intentar almacenar el PDF de la factura.");
                            }
                            if (!$resXml) {
                                throw new ErrorException("Ocurrió al intentar almacenar el XML de la factura.");
                            }
                            // Se almacena el UUID del CFDI *
                            $vals = [];
                            $index = [];
                            $simple = base64_decode($result['OutputFile']);
                            $p = xml_parser_create();
                            xml_parse_into_struct($p, $simple, $vals, $index);
                            xml_parser_free($p);
                            foreach ($vals as $key => $item) {
                                if (isset($item['tag'])) {
                                    if ($item['tag'] === "TFD:TIMBREFISCALDIGITAL") {
                                        foreach ($item['attributes'] as $key => $atributo) {
                                            if ($key == "UUID") {
                                                $cfdi = Cfdi::findOrFail($request->input('id_cfdi'));
                                                $cfdi->uuid = $atributo;
                                                $cfdi->estatus = 2;
                                                $cfdi->estatus_timbrado = 2;
                                                $cfdi->updated_by = Auth::user()->id;
                                                $cfdi->fecha_timbrado = Carbon::now();
                                                $cfdi->save();
                                            }
                                        }
                                    }
                                }
                            }
                            return response([
                                'success' => true,
                                'message' => $result['ResultMessage'],
                                'data'    => [
                                    'pdf_file' => Storage::disk('public')->url($this->folderPathPdf . $cfdi->id_cfdi . '.pdf'),
                                    'xml_file' => Storage::disk('public')->url($this->folderPathXml . $cfdi->id_cfdi . '.xml')
                                ] 
                            ]);
                        } else {
                            throw new ErrorException($result['ResultCode'] . "|" . $result['ResultMessage']);
                        }
                    } else {
                        throw new ErrorException($result['ResultCode'] . "|" . $result['ResultMessage']);
                    }
                } else {
                    throw new Exception("Este CFDI ya se encuentra timbrado.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos." . implode(",", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Se envía petición a SERES de cancelación de CFDI.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function cancelCFDI(Request $request) : \Illuminate\Http\Response
    {
        try {
            $validator = Validator::make($request->all(),
                [
                    'id_cfdi' => "required",
                    'sel_motivo' => "required"
                ],
                [
                    'required' => "El campo :attribute es obligatorio.",
                    'not_in' => "Debe seleccionar un :attribute"
                ],
                [
                    'id_cfdi' => "ID CFDI",
                    'sel_motivo' => "Motivo Cancelación"
                ]
            );
            if (!$validator->fails()) {
                $cfdi = $this->get($request->input('id_cfdi'));
                //if ($factura['generales']['estatus_timbrado']['value'] < 2) {
                if (true) {
                    $xml = new \SimpleXMLElement('
                    <soap:Envelope xmlns:soap="http://www.w3.org/2003/05/soap-envelope" xmlns:can="http://ws.seres.com/wsdl/20150301/CancellCFDi/">
                       <soap:Header>
                          <wsse:Security xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd" xmlns:wsu="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-utility-1.0.xsd">
                             <wsse:UsernameToken>
                                <wsse:Username Type="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-username-token-profile-1.0#PasswordText">ws.AVI040607MF6</wsse:Username>
                                <wsse:Password>Nwa3ns9v</wsse:Password>
                             </wsse:UsernameToken>
                          </wsse:Security>
                       </soap:Header>
                       <soap:Body>
                          <can:cancellCFDi>
                             <parameters>
                                <EFacturaService>MX</EFacturaService>
                                <TaxIdentification>
                                    <TaxIdCountry>MX</TaxIdCountry>
                                    <TaxIdSenderNumber>AVI040607MF6</TaxIdSenderNumber>
                                    <TaxIdReceiverNumber>' . $cfdi['cfdi']['cliente']->rfc . '</TaxIdReceiverNumber>
                                </TaxIdentification>
                                <uuid>' . $cfdi['cfdi']['uuid'] . '</uuid>
                                <total>' . number_format($cfdi['cfdi']['total'], 2, '.', '') . '</total>
                                <motivo>' . str_pad($request->input('sel_motivo'),2,"0",STR_PAD_LEFT) . '</motivo>
                             </parameters>
                          </can:cancellCFDi>
                       </soap:Body>
                    </soap:Envelope>');
                    // Se limpia el XML para poder enviarse por SOAP *
                    $dom = dom_import_simplexml($xml);
                    $cleanXML = preg_replace('/xmlns[^=]*="[a-z]*"/i', '',
                    $dom->ownerDocument->saveXML($dom->ownerDocument->documentElement));
                    $client = new Client();
                    $response = $client->post(env('URL_SERES_CANCEL'), [
                        'headers' => [
                          'Content-Type' => 'text/xml'
                        ],
                        'body' => $cleanXML
                    ]);
                    // Se recibe la respuesta del WSDL *
                    $xml = new \SimpleXMLElement(preg_replace("/(<\/?)(\w+):([^>]*>)/", "$1$2$3", 
                        $response->getBody()->getContents()));
                    $body = $xml->xpath('//SBody')[0];
                    $array = json_decode(json_encode((array)$body), true);
                    $result = $array['ns2cancellCFDiResponse']['parameters'];
                    $respuesta = ServicioRespuesta::create([
                                                    'id_cfdi' => $request->input('id_cfdi'),
                                                    'action' => "cancelCFDI",
                                                    'tipo_comprobante' => "",
                                                    'respuesta' => $result['ResultCode'],
                                                    'mensaje' => $result['ResultMessage'],
                                                    'created_by' => Auth::user()->id,
                                                    'created_at' => Carbon::now()
                                                ]);
                    if ($result['ResultCode'] == 1) {
                        $doc = Cfdi::find($request->input('id_cfdi'));
                        $doc->estatus = 9;
                        $doc->estatus_timbrado = 9;
                        $doc->updated_by = Auth::user()->id;
                        $doc->save();

                        $comp = ComplementoPago::where('id_cfdi', $request->input('id_cfdi'))
                                                ->update([
                                                    'estatus' => 9,
                                                    'updated_by' => Auth::user()->id
                                                ]);
                        return response([
                            'success'  => true,
                            'messageR' => $result['ResultMessage'],
                            'message'  => "Se canceló el CFDI con folio fiscal " . $cfdi['cfdi']['uuid'] . 
                            " correctamente.",
                        ]);
                    } else {
                        throw new ErrorException($result['ResultCode'] . "|" . $result['ResultMessage']);
                    }
                } else {
                    throw new Exception("Este CFDI ya se encuentra cancelado.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos." . implode(",", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'type' => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response([
                'success' => false,
                'type' => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Se cancela la factura sin ser timbrada *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function cancelar(Request $request)
    {
        try {
            $values = [
                'id_cfdi' => "required"
            ];
            $messages = [
                'required' => "El campo :attribute es obligatorio.",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id_cfdi' => "ID CDI",
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $cfdi = Cfdi::find($request->input('id_cfdi'));
                if ($cfdi->estatus != 9) {
                    $cfdi->estatus = 9;
                    $cfdi->estatus_timbrado = 9;
                    $cfdi->updated_by = Auth::user()->id;
                    if ($cfi->save()) {
                        return response([
                            'success' => true,
                            'message' => "Se canceló el CFDI folio " . $request->input('id_cfdi') . 
                            ", correctamente.",
                        ]);
                    } else {
                        throw new ErrorException("No fue posible cancelar el cfdi.");
                    }
                } else {
                    throw new Exception("Este cfdi ya se encuentra cancelado.");
                }
            } else {
                throw new ErrorException("Se requiere el campo: id_cfdi");
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ], 400);
        } catch (Exception $e) {
            return response([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtiene cfdis vigentes para notas de crédito.
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
    public function listCFDIs(Request $request) : \Illuminate\Http\Response
    {
        try {
            $cfdis = Cfdi::select('id_cfdi', 'uuid')
                        ->where('tipo_comprobante', '=', 'I')
                        ->where('estatus', '=', 2)
                        ->where('estatus_timbrado', '=', 2)
                        ->where('id_cliente', $request->route('sel_cliente'))
                        ->orderBy('created_at', 'DESC')
                        ->groupBy('id_cfdi', 'uuid')
                        ->get();
            if ($cfdis) {
                return response([
                    'success' => true,
                    'data' => $cfdis
                ], 200);
            } else {
                throw new Exception("No se encontraron cfdis vigentes.");
            }
        } catch (Exception $e) {
            return response([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtiene cfdis vigentes para complementos de pago.
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
    public function listFolios() : \Illuminate\Http\Response
    {
        try {
            $cfdis = Cfdi::select('cfdi.id_cfdi', 'cfdi.uuid', 
                            DB::raw('SUM(cfdi_concepto.importe) AS monto'), 
                            DB::raw('SUM(cfdi_concepto.traslado_iva) AS monto_iva'), 
                            DB::raw('SUM(cfdi_concepto.retencion_iva) AS monto_ret_iva'), 
                            DB::raw('SUM(cfdi_concepto.retencion_isr) AS monto_ret_isr'))
                        ->join('cfdi_concepto', 'cfdi.id_cfdi', '=', 'cfdi_concepto.id_cfdi')
                        ->where('cfdi.estatus', '=', 2)
                        ->where('cfdi.estatus_pago', '<>', 1)
                        ->where('cfdi.metodo_pago', '=', "PPD")
                        ->orderBy('cfdi.created_at', 'DESC')
                        ->groupBy('cfdi.id_cfdi', 'cfdi.uuid')
                        ->get();
            if ($cfdis) {
                return response([
                    'success' => true,
                    'data' => $cfdis
                ], 200);
            } else {
                throw new Exception("No se encontraron cfdis vigentes.");
            }
        } catch (Exception $e) {
            return response([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Se envía la petición a SERES para el timbrado del CFDI de complemento de pago *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function timbrarComplementoPago(Request $request)
    {
        try {
            $values = [
                'id_cfdi' => "required"
            ];
            $messages = [
                'required' => "El campo :attribute es obligatorio.",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id_cfdi' => "ID CFDI",
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $complemento = $this->getComplementoPago($request->input('id_cfdi'));
                if ($complemento['cfdi']['estatus'] < 2) {
                    //return view('facturacion.complemento-pago', ['comprobante' => $complemento]);
                    $xml = new \SimpleXMLElement('
                    <soap:Envelope xmlns:get="http://ws.seres.com/wsdl/20150301/GetCFDi/" xmlns:soap="http://www.w3.org/2003/05/soap-envelope">
                       <soap:Header>
                          <wsse:Security xmlns:wsse="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd" xmlns:wsu="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-utility-1.0.xsd">
                             <wsse:UsernameToken>
                                <wsse:Username>ws.AVI040607MF6</wsse:Username>
                                <wsse:Password Type="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-username-token-profile-1.0#PasswordText">Nwa3ns9v</wsse:Password>
                             </wsse:UsernameToken>
                          </wsse:Security>
                       </soap:Header>
                       <soap:Body>
                          <get:publishDocument>
                             <parameters>
                                <EFacturaService>MX</EFacturaService>
                                <TaxIdentification>
                                   <TaxIdCountry>MX</TaxIdCountry>
                                   <TaxIdNumber>AVI040607MF6</TaxIdNumber>
                                </TaxIdentification>
                                <InputFile>'.base64_encode(view('facturacion.complemento-pago', ['comprobante' => $complemento])->render()).
                                '</InputFile>
                                <PDFFile>S</PDFFile>
                             </parameters>
                          </get:publishDocument>
                       </soap:Body>
                    </soap:Envelope>');
                    // Se limpia el XML para poder enviarse por SOAP *
                    $dom = dom_import_simplexml($xml);
                    $cleanXML = preg_replace('/xmlns[^=]*="[a-z]*"/i', '',
                    $dom->ownerDocument->saveXML($dom->ownerDocument->documentElement));
                    $client = new Client();
                    $response = $client->post(env('URL_SERES_GET'), [
                        'headers' => [
                          'Content-Type' => 'text/xml'
                        ],
                        'body' => $cleanXML
                    ]);
                    // Se recibe la respuesta del WSDL *
                    $xml = new \SimpleXMLElement(preg_replace("/(<\/?)(\w+):([^>]*>)/", "$1$2$3", 
                        $response->getBody()->getContents()));
                    $body = $xml->xpath('//SBody')[0];
                    $array = json_decode(json_encode((array)$body), true);
                    $result = $array['ns2publishDocumentResponse']['parameters'];
                    $respuesta = ServicioRespuesta::create([
                                                    'id_cfdi' => $request->input('id_cfdi'),
                                                    'tipo_comprobante' => "P",
                                                    'action' => "getCFDI",
                                                    'respuesta' => $result['ResultCode'],
                                                    'mensaje' => $result['ResultMessage'],
                                                    'created_by' => Auth::user()->id,
                                                    'created_at' => Carbon::now()
                                                ]);
                    if ($result['ResultCode'] == 1) {
                        if (isset($result['OutputFile'])) {
                            $fs = Storage::disk('public');
                            $resPdf = $fs->put($this->folderPathCompPdf . $request->input('id_cfdi') . ".pdf", 
                                base64_decode($result['OutputPDFFile']));
                            $resXml = $fs->put($this->folderPathCompXml . $request->input('id_cfdi') . ".xml", 
                                base64_decode($result['OutputFile']));
                            if (!$resPdf) {
                                throw new ErrorException("Ocurrió al intentar almacenar el PDF del CFDI.");
                            }
                            if (!$resXml) {
                                throw new ErrorException("Ocurrió al intentar almacenar el XML del CFDI.");
                            }
                            // Se almacena en la tabla de facturas el UUID *
                            $vals = [];
                            $index = [];
                            $simple = base64_decode($result['OutputFile']);
                            $p = xml_parser_create();
                            xml_parse_into_struct($p, $simple, $vals, $index);
                            xml_parser_free($p);
                            foreach ($vals as $key => $item) {
                                if (isset($item['tag'])) {
                                    if ($item['tag'] === "TFD:TIMBREFISCALDIGITAL") {
                                        foreach ($item['attributes'] as $key => $atributo) {
                                            if ($key == "UUID") {
                                                $cfdi = Cfdi::findOrFail($request->input('id_cfdi'));
                                                $cfdi->uuid = $atributo;
                                                $cfdi->estatus = 2;
                                                $cfdi->estatus_timbrado = 2;
                                                $cfdi->estatus_pago = 1;
                                                $cfdi->fecha_timbrado = Carbon::now();
                                                $cfdi->updated_at = Carbon::now();
                                                $cfdi->updated_by = Auth::user()->id;
                                                $cfdi->save();
                                                $saldo = 0;
                                                foreach ($complemento['pagos'] as $pago) {
                                                    if (intval($pago['importe_saldo_insoluto']) <= 0) {
                                                        $cfdiRel = Cfdi::findOrFail($pago['cfdi_relacion']);
                                                        $cfdiRel->estatus_pago = 1;
                                                        $cfdiRel->updated_by = Auth::user()->id;
                                                        $cfdiRel->updated_at = Carbon::now();
                                                        $cfdiRel->save();
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                            return response([
                                'success' => true,
                                'message' => $result['ResultMessage']
                            ]);
                        } else {
                            throw new ErrorException($result['ResultCode'] . "|" . $result['ResultMessage']);
                        }
                    } else {
                        throw new ErrorException($result['ResultCode'] . "|" . $result['ResultMessage']);
                    }
                } else {
                    throw new Exception("Este complemento de pago ya se encuentra timbrado.");
                }
            } else {
                throw new ErrorException("Se requiere el campo: " . implode(",", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }
}
