<?php

namespace App\Models\Facturacion;

use App\Models\Catalogo\CatMoneda;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComplementoPago extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cfdi_complemento_pago";
    protected $primaryKey = "id_complemento";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_cfdi',
        'id_factura_relacion',
        'fecha_pago',
        'id_forma_pago',
        'id_moneda',
        'tipo_cambio',
        'fecha_pago',
        'num_parcialidad',
        'num_operacion',
        'objeto_impuesto',
        'serie',
        'equivalencia',
        'importe_saldo_anterior',
        'importe_pagado',
        'importe_saldo_insoluto',
        'estatus',
        'created_by',
        'created_at'
    ];

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }

    public function moneda()
    {
        return $this->belongsTo(CatMoneda::class, 'id_moneda', 'id_moneda');
    }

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
            default:
                return [
                    'value' => 0,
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
}
