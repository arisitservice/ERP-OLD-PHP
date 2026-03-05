<?php

namespace App\Models\Facturacion;

use Carbon\Carbon;
use App\Models\Catalogo\CatCliente;
use App\Models\Catalogo\CatMoneda;
use App\Models\Catalogo\CatUsoFactura;
use App\Models\Catalogo\CatRegimenFiscal;
use App\Models\Catalogo\ClienteDetalle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cfdi extends Model
{
    use HasFactory;

    const TIPO_CFDI = "FACTURA";
    const TIPO_NC = "NOTA CRÉDITO";
    const TIPO_CP = "COMPLEMENTO PAGO";
    const PREFIX_CFDI = "F";
    const PREFIX_NC = "NC";
    const PREFIX_CP = "CP";
    const CLAVE_SERV_FACT_SAT = 84111506;
    const CLAVE_UNIDAD_ACT_SAT = "ACT";
    protected $connection = "erp";
    protected $table = "cfdi";
    protected $primaryKey = "id_cfdi";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tipo_comprobante',
        'id_factura_relacion',
        'rfc_destino',
        'id_cliente',
        'id_uso_cfdi',
        'id_moneda',
        'tipo_cambio',
        'id_medio_pago',
        'objeto_impuesto',
        'notas',
        'metodo_pago',
        'estatus',
        'estatus_timbrado',
        'estatus_pago',
        'created_by',
        'created_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @return array
     **/
    public function getEstatus() : array
    {
        switch ($this->estatus) {
            case 0:
                return [
                    'value' => 0,
                    'color' => "red",
                    'label' => "BAJA"
                ];
                break;
            case 1:
                return [
                    'value' => 1,
                    'color' => "yellow",
                    'label' => "PENDIENTE"
                ];
                break;
            case 2:
                return [
                    'value' => 2,
                    'color' => "green",
                    'label' => "FACTURADA"
                ];
                break;
            case 9:
                return [
                    'value' => 9,
                    'color' => "red",
                    'label' => "CANCELADA"
                ];
                break;
        }
    }

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @return array
     **/
    public function getEstatusTimbrado() : array
    {
        switch ($this->estatus_timbrado) {
            case 0:
            case 1:
                return [
                    'value' => 1,
                    'color' => "red",
                    'label' => "SIN TIMBRAR"
                ];
                break;
            case 2:
                return [
                    'value' => 2,
                    'color' => "green",
                    'label' => "TIMBRADA"
                ];
            case 9:
                return [
                    'value' => 9,
                    'color' => "red",
                    'label' => "CANCELADA"
                ];
                break;
        }
    }

    /**
     * Obtiene la información del estatus del pago de la factura *
     *
     * @access public
     * @return array
     **/
    public function getEstatusPago() : array
    {
        switch ($this->estatus_pago) {
            case 0:
                return [
                    'value' => 0,
                    'color' => "red",
                    'label' => "SIN PAGAR"
                ];
                break;
            case 1:
                return [
                    'value' => 1,
                    'color' => "green",
                    'label' => "PAGADA"
                ];
                break;
            default:
                return [
                    'value' => -1,
                    'color' => "red",
                    'label' => "DESCONOCIDO"
                ];
                break;
        }
    }

    /**
     * Obtiene  *
     *
     * @access public
     * @return array
     **/
    public function formaPago() : array
    {
        switch ($this->id_medio_pago) {
            case 0:
                return [
                    'value'     => 0,
                    'clave_sat' => "00",
                    'label'     => "N/D"
                ];
                break;
            case 1:
                return [
                    'value'     => 1,
                    'clave_sat' => "01",
                    'label'     => "Efectivo"
                ];
                break;
            case 2:
                return [
                    'value'     => 2,
                    'clave_sat' => "02",
                    'label'     => "Cheque nominativo"
                ];
            case 3:
                return [
                    'value'     => 3,
                    'clave_sat' => "03",
                    'label'     => "Transferencia electrónica de fondos"
                ];
                break;
            case 99:
                return [
                    'value'     => 99,
                    'clave_sat' => "99",
                    'label'     => "Por definir"
                ];
                break;
        }
    }

    /**
     * Obtiene  *
     *
     * @access public
     * @return array
     **/
    public function metodoPago() : array
    {

        switch ($this->metodo_pago) {
            case 'PUE':
                return [
                    'value'     => "PUE",
                    'clave_sat' => "PUE",
                    'label'     => "Pago en una sola exhibición"
                ];
                break;
            case 'PPD':
                return [
                    'value'     => "PPD",
                    'clave_sat' => "PPD",
                    'label'     => "Pago en parcialidades"
                ];
                break;
            default:
                return [
                    'value'     => "ND",
                    'clave_sat' => "ND",
                    'label'     => "Sin Definir"
                ];
                break;
        }
    }

    public function cliente()
    {
        return $this->belongsTo(CatCliente::class, 'id_cliente', 'id_cliente');
    }

    public function clienteDetalle()
    {
        return $this->belongsTo(ClienteDetalle::class, 'id_cliente', 'id_cliente');
    }

    public function usoFactura()
    {
        return $this->belongsTo(CatUsoFactura::class, 'id_uso_cfdi', 'id_uso');
    }

    public function moneda()
    {
        return $this->belongsTo(CatMoneda::class, 'id_moneda', 'id_moneda');
    }

    public function formatFecha()
    {
        return Carbon::parse($this->created_at)->format('Y-m-d\TH:i:s');
    }

    public function fechaFactura()
    {
        return Carbon::parse($this->created_at)->format('d-m-Y');
    }

    public function getMonto()
    {
        $datos = CfdiConcepto::selectRaw('(SUM(importe) + COALESCE(SUM(traslado_iva), 0) - ' . 
                                'COALESCE(SUM(retencion_iva), 0) - COALESCE(SUM(retencion_isr), 0)) AS total')
                            ->where('id_cfdi', $this->id_cfdi)
                            ->where('estatus', 1)
                            ->first();
        return "$ " . number_format(!is_null($datos) ? $datos->total : 0, 2);
    }

    public function getMontoPago()
    {
        $datos = ComplementoPago::selectRaw('COALESCE(SUM(importe_pagado), 0) AS total')
                            ->where('id_cfdi', $this->id_cfdi)
                            ->where('estatus', 1)
                            ->first();
        return "$ " . number_format(!is_null($datos) ? $datos->total : 0, 2);
    }
}
