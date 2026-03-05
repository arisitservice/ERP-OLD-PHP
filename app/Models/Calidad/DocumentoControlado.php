<?php

namespace App\Models\Calidad;

use Auth;
use Storage;
use Carbon\Carbon;
use App\Models\Archive;
use App\Models\User;
use App\Models\Catalogo\CatTiempoRetencion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DocumentoControlado extends Model
{
    use HasFactory;

    const FOLDER_STORAGE = "docs/controlados/";

    protected $connection = "erp";
    protected $table = "docs_controlado";

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_doc',
        'id_folder',
        'nombre',
        'version',
        'codigo',
        'id_almacen',
        'id_archive',
        'estatus_revision',
        'estatus_aprobacion',
        'revisores',
        'aprobadores',
        'vencimiento',
        'tiempo_retencion',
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
    public function getArchive()
    {
        return !is_null($this->id_archive) ? Storage::disk('public')->url(Archive::findOrFail($this->id_archive)->path) : "";
    }

    /**
     * Obtiene la información del usuarios revisores.
     *
     * @access public
     * @return array
     **/
    public function getUsuarioRevision(): array
    {
        $usuarios = [];
        foreach (json_decode($this->revisores) as $userId => $item) {
            if (Auth::user()->isManager()) {
                if (Auth::user()->id == $userId) {
                    $user = User::select('id', 'name')
                                ->where('id', $userId)
                                ->first();
                    $usuarios[] = [
                        'id' => $userId,
                        'name' => $user->name,
                        'fecha' => !empty($item->fecha) ? Carbon::parse($item->fecha)->format('Y-m-d H:i:s') : "",
                        'estatus' => $this->getEstatus($item->estatus)
                    ];
                }
            } else {
                $user = User::select('id', 'name')
                            ->where('id', $userId)
                            ->first();
                $usuarios[] = [
                    'id' => $userId,
                    'name' => $user->name,
                    'fecha' => !empty($item->fecha) ? Carbon::parse($item->fecha)->format('Y-m-d H:i:s') : "",
                    'estatus' => $this->getEstatus($item->estatus)
                ];
            }
        }
        return $usuarios;
    }

    /**
     * Obtiene la información de los usuarios aprobadores.
     *
     * @access public
     * @return array
     **/
    public function getUsuarioAprobacion(): array
    {
        $usuarios = [];
        foreach (json_decode($this->aprobadores) as $userId => $item) {
            if (Auth::user()->isManager()) {
                if (Auth::user()->id == $userId) {
                    $user = User::select('id', 'name')
                                ->where('id', $userId)
                                ->first();
                    $usuarios[] = [
                        'id' => $userId,
                        'name' => $user->name,
                        'fecha' => !empty($item->fecha) ? Carbon::parse($item->fecha)->format('Y-m-d H:i:s') : "",
                        'estatus' => $this->getEstatus($item->estatus)
                    ];
                }
            } else {
                $user = User::select('id', 'name')
                            ->where('id', $userId)
                            ->first();
                $usuarios[] = [
                    'id' => $userId,
                    'name' => $user->name,
                    'fecha' => !empty($item->fecha) ? Carbon::parse($item->fecha)->format('Y-m-d H:i:s') : "",
                    'estatus' => $this->getEstatus($item->estatus)
                ];
            }
        }
        return $usuarios;
    }

    /**
     * Calcula fecha de vencimiento de en base al tiempo de retención.
     *
     * @access public
     * @param integer $idTiempoRetencion
     * @return string
     **/
    public static function getVencimiento($idTiempoRetencion): string
    {
        $tiempoRetencion = CatTiempoRetencion::findOrFail($idTiempoRetencion);
        if (!is_null($tiempoRetencion)) {
            return Carbon::now()->copy()->addYears($tiempoRetencion->valor);
        } else {
            return Carbon::now();
        }
    }

    /**
     * Obtiene estatus de vencimiento.
     *
     * @access public
     * @return array
     **/
    public function getEstatusVencimiento(): array
    {
        $fecha = Carbon::parse(Carbon::now()->format('Y-m-d'));
        if (intval($fecha->diffInDays($this->vencimiento)) <= 0) {
            return [
                'value' => 0,
                'color' => "red",
                'label' => "VENCIDO"
            ];
        } else {
            return [
                'value' => 1,
                'color' => "green",
                'label' => "VIGENTE"
            ];
        }
    }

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
     * Obtiene etiqueta de estatus del documento.
     *
     * @access public
     * @return array
     **/
    public function getEstatus(): array
    {
        switch ($this->estatus) {
            case 2:
                return [
                    'value' => 2,
                    'color' => "yellow",
                    'label' => "PENDIENTE"
                ];
                break;
            case 1:
                return [
                    'value' => 1,
                    'color' => "green",
                    'label' => "APROBADO"
                ];
                break;
            case 0:
                return [
                    'value' => 0,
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
