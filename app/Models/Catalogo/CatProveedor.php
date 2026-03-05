<?php

namespace App\Models\Catalogo;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatProveedor extends Model
{
    use HasFactory;

    protected $connection = "sivica";
    protected $table = "cat_proveedor";
    protected $primaryKey = "id_proveedor";

    /**
     * Obtiene la relación del catálogo de cliente *
     * 
     * @access public
     * @return object
     */
    public function cliente() : \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CatCliente::class, 'id_cliente', 'id_cliente');
    }

    /**
     * Obtiene la etiqueta del estatus del registro del catálogo *
     * 
     * @access public
     * @param integer $estatus
     * @return array
     */
    public function getEstatus($estatus = null) : array
    {
        switch (!is_null($estatus) ? $estatus : $this->estatus) {
            case 0:
                return [
                    'color' => "red",
                    'label' => [
                        'es' => "INACTIVO",
                        'en' => "INACTIVE"
                    ],
                    'value' => 0
                ];
                break;
            case 1:
                return [
                    'color' => "green",
                    'label' => [
                        'es' => "ACTIVO",
                        'en' => "ACTIVE"
                    ],
                    'value' => 1
                ];
                break;
            default:
                return [
                    'color' => "geekblue",
                    'label' => [
                        'es' => "DESCONOCIDO",
                        'en' => "UNKNOWN"
                    ],
                    'value' => null
                ];
                break;
        }
    }
}
