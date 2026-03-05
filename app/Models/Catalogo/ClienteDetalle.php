<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClienteDetalle extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "cliente_detalle";
    protected $primaryKey = "id_cliente_detalle";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_cliente',
        'tipo_servicio',
        'rfc',
        'razon_social',
        'codigo_postal',
        'id_regimen_fiscal',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at'
    ];

    /**
     * Obtiene la etiqueta del tipo de servicio *
     *
     * @access public
     * @return array
     **/
    public function getTipoServicio() : array
    {
        switch ($this->tipo_servicio) {
            case 1:
                return [
                    'value' => 1,
                    'label' => "NACIONAL"
                ];
                break;
            case 2:
                return [
                    'value' => 2,
                    'label' => "FISCAL"
                ];
                break;
            default:
                return [
                    'value' => null,
                    'label' => "DESCONOCIDO"
                ];
                break;
        }
    }

    public function regimenFiscal()
    {
        return $this->belongsTo(CatRegimenFiscal::class, 'id_regimen_fiscal', 'id_regimen_fiscal');
    }
}
