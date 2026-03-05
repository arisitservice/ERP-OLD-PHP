<?php

namespace App\Http\Controllers\API\Calidad;

use Auth;
use ErrorException;
use Exception;
use Carbon\Carbon;
use App\Models\Calidad\Folder;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class FolderController extends Controller
{
    /**
     * Obtiene los registros almacenados *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function list() : \Illuminate\Http\JsonResponse
    {
        try {
            $rows = Folder::orderBy('nombre', 'ASC')
                            ->where('estatus', '<>', 9)
                            ->get();
            if ($rows->count() > 0) {
                return response()->json([
                    'data'    => $rows,
                    'seccion' => "Calidad" 
                ]);
            } else {
                throw new Exception("No se encontraron registros.");
            }
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Almacena registro *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'nombre'     => "required",
                'id_seccion' => "required"
            ];
            $messages = [
                'required' => ":attribute"
            ];
            $attributes = [
                'nombre'     => "nombre",
                'id_seccion' => "id_seccion"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $model = Folder::create([
                    'nombre'     => mb_strtoupper(trim($request->input('nombre'))),
                    'id_seccion' => $request->input('id_seccion'),
                    'estatus'    => 1,
                    'created_by' => Auth::user()->id
                ]);
                if ($model) {
                    return response()->json([
                        'success' => true,
                        'message' => "Se creó correctamente el folder."
                    ]);
                } else {
                    throw new ErrorException("Ocurrio al intentar crear el folder.");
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
     * Obtiene registro *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id_folder' => "required"
            ];
            $messages = [
                'required' => ":attribute"
            ];
            $attributes = [
                'id_folder' => "id_folder"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = Folder::findOrFail($request->input('id_folder'));
                if ($row) {
                    return response()->json([
                        'success' => true,
                        'seccion' => "Calidad", 
                        'data'    => $row
                    ]);
                } else {
                    throw new ErrorException("Ocurrio al intentar obtener el folder.");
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
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Actualiza registro *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id_folder'  => "required",
                'nombre'     => "required",
                'id_seccion' => "required"
            ];
            $messages = [
                'required' => ":attribute"
            ];
            $attributes = [
                'id_folder'  => "id_folder",
                'nombre'     => "nombre",
                'id_seccion' => "id_seccion"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = Folder::findOrFail($request->input('id_folder'));
                $row->nombre = mb_strtoupper(trim($request->input('nombre')));
                $row->id_seccion = $request->input('id_seccion');
                $row->updated_by = Auth::user()->id;
                if ($row->save()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Se actualizó correctamente la información del folder.",
                        'data'    => $row
                    ]);
                } else {
                    throw new ErrorException("Ocurrio al intentar actualizar la información del folder.");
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
                'message' => $e->getMessage()
            ]);
        }   
    }

    /**
     * Elimina registro *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $values = [
                'id_folder' => "required"
            ];
            $messages = [
                'required' => ":attribute"
            ];
            $attributes = [
                'id_folder' => "id_folder"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $row = Folder::findOrFail($request->input('id_folder'));
                if ($row->estatus != 9) {
                    $row->estatus = 9;
                    $row->updated_by = Auth::user()->id;
                    if ($row->save()) {
                        return response()->json([
                            'success' => true,
                            'data'    => $row
                        ]);
                    } else {
                        throw new ErrorException("Ocurrio al intentar eliminar el folder.");
                    }
                } else {
                    throw new Exception("El folder se encuentra eliminado.");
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
                'message' => $e->getMessage()
            ]);
        }
    }
}
