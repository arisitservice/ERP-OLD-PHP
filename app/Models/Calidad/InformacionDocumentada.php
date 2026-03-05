<?php

namespace App\Models\Calidad;

use App\Models\User;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InformacionDocumentada extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "informacion_documentada";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'codigo',
        'id_almacen',
        'revisado_by',
        'estatus',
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

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @param integer $userId
     * @return mixed
     **/
    public function getNombreUsuario($userId = null) : \App\Models\User | string
    {
        return !is_null($userId) ? User::select('id', 'name', 'id_cliente')->where('id', $userId)->first() : "N/D";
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
}
