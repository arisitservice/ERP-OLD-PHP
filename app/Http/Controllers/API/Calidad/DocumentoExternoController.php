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
use App\Models\Calidad\DocumentoExterno;
use App\Models\Calidad\Folder;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;


class DocumentoExternoController extends Controller
{
    private $_folderNameStorage = "docs/externos/";

    /**
     * Obtiene todos los registros de documentos externos.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request): \Illuminate\Http\Response
    {
        try {
            $rows = [];
            $model = DocumentoExterno::where('estatus', '<>', 9);
            foreach ($model->get() as $row) {
                $rows[] = [
                    'key' => $row->id,
                    'id' => $row->id,
                    'nombre' => $row->nombre,
                    'codigo' => $row->codigo,
                    'archive' => $row->getArchive(),
                    'archive_ext' => !is_null($row->getArchive()) ? pathinfo(storage_path($row->getArchive()), PATHINFO_EXTENSION) : null,
                    'elaborado' => $row->getNombreUsuario($row->created_by),
                    'estatus' => $row->getEstatus(),
                    'descargable' => $row->descargable
                ];
            }
            if (!empty($rows)) {
                return response([
                    'status' => true,
                    'data' => $rows
                ], 200);
            } else {
                throw new Exception("No se encontraron registros.");
            }
        } catch (ErrorException $e) {
            return response([
                'status' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ], 422);
        } catch (Exception $e) {
            return response([
                'status' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Almacena registro de un documento externo.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request): \Illuminate\Http\Response
    {
        try {
            $validate = DocumentoExterno::validate($request->all());
            if (!$validate->fails()) {
                $doc = new DocumentoExterno;
                $doc->nombre = $request->input('nombre');
                $doc->codigo = $request->input('codigo');
                $doc->descargable = $request->input('descargable') == true ? 1 : 0;
                $doc->estatus = 1;
                $doc->created_by = Auth::user()->id;
                if (isset($_FILES['archivo_adjunto'])) {
                    $ext = pathinfo($_FILES['archivo_adjunto']['name'], PATHINFO_EXTENSION);
                    $serverFilePath = $this->_folderNameStorage . round(microtime(true) * 1000) . "." . $ext;
                    $originalFileName = $_FILES['archivo_adjunto']['name'];
                    $res = Storage::disk('public')->put($serverFilePath, fopen($_FILES['archivo_adjunto']['tmp_name'], 'r+'));
                    if ($res) {
                        $file = Archive::create([
                            'nombre' => $originalFileName,
                            'path' => $serverFilePath,
                            'estatus' => 1,
                            'created_by' => Auth::user()->id,
                            'created_at' => Carbon::now()
                        ]);
                        $doc->id_archive = $file->id;
                    }
                }
                if ($doc->save()) {
                    return response([
                        'status' => true,
                        'message' => "Se almacenó correctamente el documento",
                        'data' => [
                            'id' => $doc->id,
                            'nombre' => $doc->nombre,
                            'codigo' => $doc->codigo,
                            'descargable' => $doc->descargable,
                            'estatus' => $doc->estatus,
                            'archive' => $doc->getArchive()
                        ]
                    ], 201);
                } else {
                    throw new ErrorException("Ocurrió al intentar almacenar el documento");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validate->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'status' => false,
                'type' => "error",
                'message' => "Error: " . $e->getMessage()
            ], 422);
        } catch (Exception $e) {
            return response([
                'status' => false,
                'type' => "warning",
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Almacena registro de un documento externo.
     * 
     * @access public
     * @param integer $id
     * @return \Illuminate\Http\Response
     */
    public function update($id): \Illuminate\Http\Response
    {
        try {
            $validate = DocumentoExterno::validateGet($id);
            //if (!$validate->fails()) {
            if (true) {
                $doc = DocumentoExterno::findOrFail($id);
                if ($doc) {
                    return response([
                        'status' => true,
                        'message' => "Se almacenó correctamente el documento",
                        'data' => $doc
                    ], 201);
                } else {
                    throw new ErrorException("Ocurrió al intentar almacenar el documento");
                }
            } else {
                throw new Exception("Son requeridos los siguientes campos: " . implode(", ", $validate->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'status' => false,
                'type' => "error",
                'message' => "Error: " . $e->getMessage()
            ], 422);
        } catch (Exception $e) {
            return response([
                'status' => false,
                'type' => "warning",
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     *
     * 
     * @access public
     * @param integer $id
     * @return \Illuminate\Http\Response
     */
    public function show($id): \Illuminate\Http\Response
    {
        try {
            $validate = DocumentoExterno::validateGet($id);
            if ($validate) {
            //if (!$validate->fails()) {
                $doc = DocumentoExterno::findOrFail($id);
                if ($doc) {
                    return response([
                        'status' => true,
                        'data' => [
                            'id' => $doc->id,
                            'nombre' => $doc->nombre,
                            'codigo' => $doc->codigo,
                            'archive' => $doc->getArchive(),
                            'elaborado' => $doc->getNombreUsuario($doc->created_by),
                            'descargable' => $doc->descargable,
                            'estatus' => $doc->getEstatus()
                        ]
                    ], 200);
                } else {
                    throw new Exception("No se encontró el documento solicitado");
                }
            } else {
                throw new ErrorException("Son requeridos los siguientes campos: " . implode(", ", $validate->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'status' => false,
                'type' => "error",
                'message' => "Error: " . $e->getMessage()
            ], 422);
        } catch (Exception $e) {
            return response([
                'status' => false,
                'type' => "warning",
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     *
     * 
     * @access public
     * @param integer $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id): \Illuminate\Http\Response
    {
        try {
            $validate = DocumentoExterno::validateGet($id);
            if ($validate) {
            //if (!$validate->fails()) {
                $doc = DocumentoExterno::findOrFail($id);
                if ($doc) {
                    if ($doc->estatus != 9 ) {
                        $doc->estatus = 9;
                        //$doc->updated_by = Auth::user()->id;
                        $doc->updated_by = 10;
                        if ($doc->save()) {
                            return response([
                                'status' => true,
                                'message' => "Documento eliminado"
                            ], 204);
                        } else {
                            throw new ErrorException("No se puedo eliminar el documento.");
                        }
                    } else {
                        throw new ErrorException("El documento ya se encuentra eliminado.");
                    }
                } else {
                    throw new Exception("No se encontraron registros.");
                }
            } else {
                throw new ErrorException("Son requeridos los siguientes campos: " . implode(", ", $validate->errors()->all()));
            }
        } catch (ErrorException $e) {
            return response([
                'status' => false,
                'type'    => "error",
                'message' => "Error: " . $e->getMessage()
            ], 422);
        } catch (Exception $e) {
            return response([
                'status' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }
}
