<?php

namespace App\Models\Calidad;

use Storage;
use App\Models\Archive;
use App\Models\User;
use App\Models\Catalogo\CatTiempoRetencion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DocumentoExterno extends Model
{
    use HasFactory;

    protected $connection = "erp";
    protected $table = "docs_externo";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'codigo',
        'id_archive',
        'estatus_revision',
        'estatus_aprobacion',
        'descargable',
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
     * The attributes that should be for validation.
     *
     * @var array<string, string>
     */
    protected static $attributesRules = [
        'id' => "ID Documento",
        'nombre' => "Nombre",
        'codigo' => "Código"
    ];

    /**
     * Devuelve las reglas para crear un documento externo.
     *
     * @access public
     * @return array
     **/
    public static function createRules(): array
    {
        return [
            'nombre' => "required",
        ];
    }

    /**
     * Devuelve las reglas para obtener un documento externo.
     *
     * @access public
     * @return array
     **/
    public static function getRules(): array
    {
        return ['id' => "required"];
    }

    /**
     * Devuelve los mensajes de las reglas de validación.
     *
     * @access public
     * @return array
     **/
    public static function messagesRules(): array
    {
        return [
            'required' => ":attribute.",
            'not_in'   => "Debe seleccionar un :attribute"
        ];
    }

    /**
     * .
     *
     * @access public
     * @param 
     * @return \Illuminate\Validation\Validator
     **/
    public static function validate($request): \Illuminate\Validation\Validator
    {
        return Validator::make($request, self::createRules(), self::messagesRules(), self::$attributesRules);
    }

    /**
     * .
     *
     * @access public
     * @param 
     * @return \Illuminate\Validation\Validator
     **/
    public static function validateGet($id): bool | \Illuminate\Validation\Validator
    {
        //return Validator::make($id, self::getRules(), self::messagesRules(), self::$attributesRules);
        return !is_null($id) ? true : false;
    }

    /**
     *  *
     *
     * @access public
     * @return object
     **/
    public function tiempoRetencion()
    {
        return $this->belongsTo(CatTiempoRetencion::class, 'tiempo_retencion', 'id');
    }

    /**
     *  *
     *
     * @access public
     * @return object
     **/
    public function getArchive(): string
    {
        return !is_null($this->id_archive) ? Storage::disk('public')->url(Archive::findOrFail($this->id_archive)->path) : "";
    }

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @param integer $userId
     * @return mixed
     **/
    public function getNombreUsuario($userId = null): \App\Models\User | string
    {
        return !is_null($userId) ? User::select('id', 'name', 'id_cliente')->where('id', $userId)->first() : "N/D";
    }

    /**
     * Obtiene la información del estatus *
     *
     * @access public
     * @return array
     **/
    public function getEstatus(): array
    {
        switch ($this->estatus) {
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
                    'label' => "APROBADO"
                ];
                break;
            case 3:
                return [
                    'value' => 3,
                    'color' => "red",
                    'label' => "RECHAZADO"
                ];
                break;
            case 9:
                return [
                    'value' => 9,
                    'color' => "red",
                    'label' => "BORRADO"
                ];
                break;
        }
    }
}
