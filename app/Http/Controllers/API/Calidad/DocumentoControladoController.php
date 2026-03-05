<?php

namespace App\Http\Controllers\API\Calidad;

use Auth;
use DB;
use ErrorException;
use Exception;
use Mail;
use Storage;
use Carbon\Carbon;
use App\Mail\NotificaAprobador;
use App\Mail\NotificaRevision;
use App\Models\Archive;
use App\Models\Calidad\DocumentoControlado;
use App\Models\Calidad\Folder;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DocumentoControladoController extends Controller
{

    /**
     * Obtiene los documentos controlados.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function list(Request $request): \Illuminate\Http\Response
    {
        try {
            $rows = [];
            if ($request->route('id_folder') > 0) {
                $model = DocumentoControlado::where('id_folder', $request->route('id_folder'))
                                            ->where('estatus', '<>', 9);
                if (!Auth::user()->isAdmin()) {
                    if (!Auth::user()->isManager()) {
                        $model = $model->where('estatus_aprobacion', 1);
                    }
                }
                $model = $model->orderBy('created_at', 'DESC');
                foreach ($model->get() as $row) {
                    $children = [];
                    $revisores = [];
                    $aprobadores = [];
                    $usuarios = true;
                    if (Auth::user()->isManager()) {
                        foreach (json_decode($row->revisores) as $userId => $item) {
                            if (Auth::user()->id == $userId) {
                                $revisores[] = $userId;
                            }
                        }
                        foreach (json_decode($row->aprobadores) as $userId => $item) {
                            if (Auth::user()->id == $userId) {
                                $aprobadores[] = $userId;
                            }
                        }
                        $usuarios = !empty(array_unique(array_merge($revisores, $aprobadores))) ? true : false;
                    }
                    if ($usuarios) {
                        foreach ($model->get() as $item) {
                            if ($row->id == $item->id_doc) {
                                $children[] = [
                                    'id'               => $item->id,
                                    'version'          => $item->version,
                                    'reg' => "",
                                    'nombre'           => $item->nombre,
                                    'codigo'           => $item->codigo,
                                    'almacen'          => $item->id_almacen,
                                    'archive'          => $item->getArchive(),
                                    'vencimiento'      => $item->getEstatusVencimiento(),
                                    'tiempo_retencion' => $item->tiempoRetencion,
                                    'revisado'         => $item->getUsuarioRevision(),
                                    'estatus_revision' => $item->estatus_revision,
                                    'aprobado'         => $item->getUsuarioAprobacion(),
                                    'estatus_aprobado' => $item->estatus_aprobacion,
                                    'elaborado'        => $item->getNombreUsuario($item->created_by),
                                    'descargable'      => $item->descargable,
                                    'estatus'          => $item->getEstatus()
                                ];
                            }
                        }
                        if ($row->version == 0) {
                            $rows[] = [
                                'key'              => $row->id,
                                'id'               => $row->id,
                                'version' => 0,
                                'reg' => "",
                                'codigo'           => $row->codigo,
                                'nombre'           => $row->nombre,
                                'almacen'          => $row->id_almacen,
                                'archive'          => $row->getArchive(),
                                'archive_ext'      => !is_null($row->getArchive()) ? pathinfo(storage_path($row->getArchive()), PATHINFO_EXTENSION) : null,
                                'vencimiento'      => $row->getEstatusVencimiento(),
                                'tiempo_retencion' => $row->tiempoRetencion,
                                'revisado'         => $row->getUsuarioRevision(),
                                'estatus_revision' => $row->estatus_revision,
                                'aprobado'         => $row->getUsuarioAprobacion(),
                                'estatus_aprobado' => $row->estatus_aprobacion,
                                'elaborado'        => $row->getNombreUsuario($row->created_by),
                                'estatus'          => $row->getEstatus(),
                                'descargable'      => $row->descargable,
                                'children'         => $children
                            ];
                        }
                    }
                }
                if (!empty($rows)) {
                    return response([
                        'success' => true,
                        'data'    => $rows
                    ]);
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Almacena registro de un documento.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id_folder' => "required",
                'codigo' => "required",
                'nombre' => "required",
                'id_almacen' => "required",
                'user_revision' => "required",
                'user_aprobacion' => "required",
                'tiempo_retencion' => "required",
                'user_elaboracion' => "required",
                'archivo_adjunto' => "required",
            ];
            $messages = [
                'required' => ":attribute.",
                'not_in' => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id_folder' => "Folder",
                'nombre' => "Nombre",
                'codigo' => "Código",
                'id_almacen' => "Almacén",
                'user_revision' => "Revisado por",
                'user_aprobacion' => "Aprobado por",
                'tiempo_retencion' => "Tiempo Retención",
                'user_elaboracion' => "Elaborado por",
                'archivo_adjunto' => "Archivo del documento"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $revisores = [];
                $aprobadores = [];
                foreach (explode(",", $request->input('user_revision')) as $item) {
                    $revisores[$item] = [
                        'fecha' => "",
                        'estatus' => 2
                    ];
                }
                foreach (explode(",", $request->input('user_aprobacion')) as $item) {
                    $aprobadores[$item] = [
                        'fecha' => "",
                        'estatus' => 2
                    ];
                }
                $model = DocumentoControlado::create([
                    'id_folder' => $request->input('id_folder'),
                    'nombre' => $request->input('nombre'),
                    'codigo' => mb_strtoupper($request->input('codigo')),
                    'version' => 0,
                    'id_almacen' => $request->input('id_almacen'),
                    'estatus_revision' => 2,
                    'estatus_aprobacion' => 2,
                    'revisores' => json_encode($revisores),
                    'aprobadores' => json_encode($aprobadores),
                    'vencimiento' => DocumentoControlado::getVencimiento($request->input('tiempo_retencion')),
                    'tiempo_retencion' => $request->input('tiempo_retencion'),
                    'descargable' => $request->input('descargable') == true ? 1 : 0,
                    'estatus' => 2,
                    'created_by' => $request->input('user_elaboracion')
                ]);
                Mail::send(new NotificaRevision());
                Mail::send(new NotificaAprobador());
                if ($model) {
                    $ext = pathinfo($_FILES["archivo_adjunto"]["name"], PATHINFO_EXTENSION);
                    $serverFileName = round(microtime(true) * 1000) . "." . $ext;
                    $serverFilePath = DocumentoControlado::FOLDER_STORAGE . $serverFileName;
                    $originalFileName = $_FILES["archivo_adjunto"]["name"];
                    $res = Storage::disk('public')->put($serverFilePath, fopen($_FILES["archivo_adjunto"]["tmp_name"], "r+"));
                    if ($res) {
                        $file = Archive::create([
                            'nombre'     => $originalFileName,
                            'path'       => $serverFilePath,
                            'estatus'    => 1,
                            'created_by' => Auth::user()->id,
                            'created_at' => Carbon::now()
                        ]);
                        $doc = DocumentoControlado::find($model->id);
                        $doc->id_archive = $file->id;
                        $doc->save();
                    }
                    return response()->json([
                        'success' => true,
                        'message' => "Se almacenó correctamente el documento."
                    ]);
                } else {
                    throw new ErrorException("Ocurrió al intentar almacenar el documento.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Almacena una nueva versión del documento *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createVersion(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id' => "required"
            ];
            $messages = [
                'required' => ":attribute."
            ];
            $attributes = [
                'id' => "ID Doc"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $doc = DocumentoControlado::findOrFail($request->input('id'));
                $docVersion = DocumentoControlado::where('id_doc', $request->input('id'));
                $model = DocumentoControlado::create([
                    'id_doc'           => $doc->id,
                    'id_folder'        => $doc->id_folder,
                    'codigo'           => $doc->codigo,
                    'nombre' => $doc->nombre,
                    'version'          => $docVersion->count() + 1,
                    'id_almacen'       => $doc->id_almacen,
                    'revisado_by'      => $doc->revisado_by,
                    'aprobado_by'      => $doc->aprobado_by,
                    'tiempo_retencion' => $doc->tiempo_retencion,
                    'estatus'          => 1,
                    'created_by'       => Auth::user()->id
                ]);
                Mail::send(new NotificaRevision());
                Mail::send(new NotificaAprobador());
                if ($model) {
                    return response()->json([
                        'success' => true,
                        'message' => "Se creó una nueva versión del documento correctamente."
                    ]);
                } else {
                    throw new ErrorException("Ocurrió al intentar crear una nueva versión del documento.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get(Request $request)
    {
        try {
            $rows = [];
            $values = [
                'id' => "required"
            ];
            $messages = [
                'required' => ":attribute",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id' => "ID Documento",
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = DocumentoControlado::findOrFail($request->input('id'));
                $rows[] = [
                    'id'               => $row->id,
                    'version'          => $row->version,
                    'codigo'           => $row->codigo,
                    'id_almacen'       => $row->id_almacen,
                    'archive'          => $row->getArchive(),
                    'vencimiento'      => "-",
                    'tiempo_retencion' => $row->tiempoRetencion,
                    'revisado'         => $row->getNombreUsuario($row->revisado_by),
                    'aprobado'         => $row->getNombreUsuario($row->aprobado_by),
                    'elaborado'        => $row->getNombreUsuario($row->created_by),
                    'estatus'          => $row->getEstatus()
                ];
                if (!empty($rows)) {
                    return response()->json([
                        'success' => true,
                        'data'    => $rows
                    ]);
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Adjunta archivo al documento hijo *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFile(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id'              => "required",
                'archivo_adjunto' => "required"
            ];
            $messages = [
                'required' => ":attribute.",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id'              => "ID Doc",
                'archivo_adjunto' => "Archivo Adjunto"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $ext = pathinfo($_FILES["archivo_adjunto"]["name"], PATHINFO_EXTENSION);
                $serverFileName = round(microtime(true) * 1000) . "." . $ext;
                $serverFilePath = DocumentoControlado::FOLDER_STORAGE . $serverFileName;
                $originalFileName = $_FILES["archivo_adjunto"]["name"];
                $res = Storage::disk('public')->put($serverFilePath, fopen($_FILES["archivo_adjunto"]["tmp_name"], "r+"));
                if ($res) {
                    $file = Archive::create([
                        'nombre'     => $originalFileName,
                        'path'       => $serverFilePath,
                        'estatus'    => 1,
                        'created_by' => Auth::user()->id,
                        'created_at' => Carbon::now()
                    ]);
                    $doc = DocumentoControlado::find($request->input('id'));
                    $doc->id_archive = $file->id;
                    $doc->save();
                }
                return response()->json([
                    'success' => true,
                    'message' => "Se almacenó correctamente el archivo adjunto al documento."
                ]);
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setRevision(Request $request)
    {
        try {
            $values = [
                'id'     => "required",
                'result' => "required"
            ];
            $messages = [
                'required' => ":attribute",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id'     => "ID Documento",
                'result' => "Respuesta"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = DocumentoControlado::findOrFail($request->input('id'));
                if ($row) {
                    $row->estatus_revision = $request->input('result');
                    $row->revisado_by = Auth::user()->id;
                    $row->revisado_at = Carbon::now();
                    $row->updated_at = Carbon::now();
                    $row->updated_by = Auth::user()->id;
                    if ($row->save()) {
                        return response()->json([
                            'success' => true,
                        ]);
                    } else {
                        throw new ErrorException("Ocurrió al intentar actualizar el estatus de revisión.");
                    }
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setAprobacion(Request $request)
    {
        try {
            $values = [
                'id'     => "required",
                'result' => "required"
            ];
            $messages = [
                'required' => ":attribute",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id'     => "ID Documento",
                'result' => "Respuesta"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = DocumentoControlado::findOrFail($request->input('id'));
                if ($row) {
                    $row->estatus_aprobacion = $request->input('result');
                    $row->aprobado_by = Auth::user()->id;
                    $row->aprobado_at = Carbon::now();
                    $row->updated_at = Carbon::now();
                    $row->updated_by = Auth::user()->id;
                    if ($row->save()) {
                        $updateDoc = DocumentoControlado::findOrFail($request->input('id'));
                        if ($request->input('result') == 2 && $row->estatus_revision == 2) {
                            $updateDoc->estatus = 2;
                            $updateDoc->updated_by = Auth::user()->id;
                            $updateDoc->updated_at = Carbon::now();
                            $updateDoc->save();
                        } else if ($request->input('result') == 3) {
                            $updateDoc->estatus = 3;
                            $updateDoc->updated_by = Auth::user()->id;
                            $updateDoc->updated_at = Carbon::now();
                            $updateDoc->save();
                        }
                        return response()->json([
                            'success' => true,
                        ]);
                    } else {
                        throw new ErrorException("Ocurrió al intentar actualizar el estatus de revisión.");
                    }
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete(Request $request)
    {
        try {
            $values = [
                'id' => "required",
            ];
            $messages = [
                'required' => ":attribute"
            ];
            $attributes = [
                'id' => "ID Documento"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = DocumentoControlado::findOrFail($request->input('id'));
                if ($row) {
                    if ($row->estatus != 9 ) {
                        $row->estatus = 9;
                        $row->updated_by = Auth::user()->id;
                        if ($row->save()) {
                            return response()->json([
                                'success' => true,
                            ]);
                        } else {
                            throw new ErrorException("No se puedo eliminar el documento.");
                        }
                    } else {
                        throw new Exception("El documento ya se encuentra eliminado.");
                    }
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validator->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ]);
        }
    }
}
