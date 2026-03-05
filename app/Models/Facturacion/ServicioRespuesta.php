<?php

namespace App\Models\Facturacion;

use Carbon\Carbon;
use App\Models\Catalogo\CatCliente;
use App\Models\Catalogo\CatUsoFactura;
use App\Models\Catalogo\CatRegimenFiscal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ServicioRespuesta extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cfdi_respuesta_seres";
    protected $primaryKey = "id_respuesta_cfdi";
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_cfdi',
        'action',
        'tipo_comprobante',
        'respuesta',
        'mensaje',
        'created_by',
        'created_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];
}
