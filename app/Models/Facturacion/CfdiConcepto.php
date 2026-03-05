<?php

namespace App\Models\Facturacion;


use App\Models\Catalogo\CatProductoServ;
use App\Models\Catalogo\CatUnidadMedida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CfdiConcepto extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cfdi_concepto";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_cfdi',
        'descripcion',
        'id_servicio',
        'id_unidad_medida',
        'cantidad',
        'valor_unitario',
        'importe',
        'traslado_iva',
        'retencion_iva',
        'retencion_isr',
        'estatus',
        'created_by',
        'created_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    public function Producto()
    {
        return $this->belongsTo(CatProductoServ::class, 'id_servicio', 'id_producto');
    }

    public function UnidadMedida()
    {
        return $this->belongsTo(CatUnidadMedida::class, 'id_unidad_medida', 'id_unidad');
    }
}
