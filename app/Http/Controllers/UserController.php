<?php

namespace App\Http\Controllers;

use Auth;
use DB;
use Exception;
use App\Traits\FormatResponse;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{

    /**
     * Se realiza la autenticación del usuario.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return json
     */
    public function authUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => "required|email",
            'password' => "required",
        ]);
        if ($validator->fails()) {
            return Response(['message' => $validator->errors()]);
        }
        if (Auth::attempt($request->all())) {
            $userAuth = Auth::user();
            if ($userAuth->access_app == "ERP" || $userAuth->access_app == "BOTH") {
                $token =  $userAuth->createToken('ERPVICA')->plainTextToken;
                $login = User::find(Auth::user()->id);
                $login->last_login = Carbon::now();
                $login->save();
                return Response(['success' => true, 'token_type' => 'bearer', 'token' => $token, 'user' => $userAuth]);
            } else {
                return Response(['success' => false,'message' => 'No cuenta permiso para acceder a esta aplicación.']);
            }
        }
        return Response(['success' => false,'message' => 'Email y/o password incorrectos.']);
    }

    /**
     * Cierra la sesión y devuelve una respuesta.
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        $user->currentAccessToken()->delete();
        return response()->json([
            'success' => true,
            'message' => 'Usuario cerró sesión correctamente.'
        ]);
    }

    /**
     * Obtiene registros de todos los usuarios.
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getListAll(): \Illuminate\Http\JsonResponse
    {
        try {
            $datos = [];
            $model = User::select('users.id', 'users.name', 'users.email', 'users.id_cliente', 'cat_cliente.alias', 
                            'cat_cliente.nombre AS nombre_cliente', 'users.id_supplier', 
                            'cat_proveedor.nombre AS nombre_proveedor', DB::raw('UPPER(cat_rol.nombre) AS nombre_rol'), 
                            'cat_proveedor.nombre_corto AS nombre_proveedor_corto', 'users.estatus', 'cat_rol.id_rol', 
                            'users.access_app', 'users.id_rol_erp')
                        ->leftjoin('cat_cliente', 'cat_cliente.id_cliente', '=', 'users.id_cliente')
                        ->leftjoin('cat_proveedor', 'cat_proveedor.id_proveedor', '=', 'users.id_supplier')
                        ->join('cat_rol', 'cat_rol.id_rol', '=', 'users.id_rol')
                        ->where('users.estatus', '<>', 9)
                        ->where('users.id', '>', 1)
                        ->where('users.access_app', '=', 'BOTH')
                        ->orWhere('users.access_app', '=', 'ERP')
                        ->orderBy('users.name', 'ASC')
                        ->get();
            if ($model) {
                foreach ($model as $row) {
                    $datos[] = [
                        'key' => $row->id,
                        'id_usuario' => $row->id,
                        'nombre' => $row->name,
                        'email' => $row->email,
                        'id_cliente' => $row->id_cliente,
                        'access_app' => $row->access_app == "BOTH" || $row->access_app == "ERP" ? true : false,
                        'cliente' => !is_null($row->id_cliente) ? $row->nombre_cliente : "VICA",
                        'id_proveedor' => $row->id_supplier,
                        'proveedor' => !is_null($row->id_supplier) ? $row->nombre_proveedor_corto : "N/A",
                        'id_rol' => $row->id_rol,
                        'id_rol_erp' => $row->id_rol_erp,
                        'rol' => $row->nombre_rol,
                        'estatus' => $row->getEstatus(),
                        'id_estatus' => $row->estatus     
                    ];
                }
                return response()->json([
                    'success' => true,
                    'data' => $datos
                ]);
            } else {
                throw new Exception("No se encontraron usuarios registrados.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type' => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Almacena registro de un usuario.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function save(Request $request)
    {
        try {
            $values = [
                'nombre'       => "required",
                'email'        => "required",
                'pass'         => "required",
                'pass_confirm' => "required"
            ];
            $messages = [
                'required' => "El campo :attribute es obligatorio.",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'nombre'       => "Nombre",
                'email'        => "Email",
                'pass'         => "Contraseña",
                'pass_confirm' => "Confirmar Contraseña"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                User::create([
                    'name'        => mb_strtoupper($request->input('nombre')),
                    'email'       => $request->input('email'),
                    'id_cliente'  => $request->input('sel_cliente') > 0 ? $request->input('sel_cliente') : null,
                    'id_supplier' => $request->input('sel_proveedor') > 0 ? $request->input('sel_proveedor') : null,
                    'password'    => bcrypt($request->input('pass')),
                    'id_rol'      => $request->input('sel_rol'),
                    'access_app'  => $request->input('access_app') ? "BOTH" : "ERP",
                    'estatus'     => 1,
                    'created_by'  => Auth::user()->id,
                    'created_at'  => Carbon::now()
                ]);
                return response()->json([
                    'success' => true,
                    'message' => "Se almacenó correctamente el usuario."
                ]);
            } else {
                throw new Exception("Son requeridos los siguientes campos.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);

        }
    }

    /**
     * Obtiene registro del usuario *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $datos = [];
            $model = User::find($request->input('id_user'));
            if ($model) {
                return response()->json([
                    'success'    => true,
                    'record'     => $model,
                    'access_app' => $model->access_app == "BOTH" ? true : false
                ]);
            } else {
                throw new Exception("User doesn't exist.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Actualiza registro de un usuario *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        try {
            $values = [
                'id_usuario'   => "required",
                'nombre'       => "required",
                'email'        => "required",
            ];
            $messages = [
                'required' => "El campo :attribute es obligatorio.",
                'not_in'   => "Debe seleccionar un :attribute"
            ];
            $attributes = [
                'id_usuario'   => "ID Usuario",
                'nombre'       => "Nombre",
                'email'        => "Email",
                'pass'         => "Contraseña",
                'pass_confirm' => "Confirmar Contraseña"
            ];
            $validator = Validator::make($request->all(), $values, $messages, $attributes);
            if (!$validator->fails()) {
                $dataForm = [
                    'name'        => mb_strtoupper($request->input('nombre')),
                    'email'       => $request->input('email'),
                    'id_cliente'  => $request->input('sel_cliente') > 0 ? $request->input('sel_cliente') : null,
                    'id_supplier' => $request->input('sel_proveedor')  > 0 ? $request->input('sel_proveedor') : null,
                    'id_rol'      => $request->input('sel_rol'),
                    'updated_by'  => Auth::user()->id
                ];
                if ($request->input('pass') != "" && $request->input('pass') == $request->input('pass_confirm')) {
                    $dataForm['password'] = bcrypt($request->input('pass'));
                }
                User::where('id', $request->input('id_usuario'))
                    ->update($dataForm);
                return response()->json([
                    'success' => true,
                    'message' => "Se actualizó correctamente el usuario."
                ]);
            } else {
                throw new Exception("Son requeridos los siguientes campos.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);

        }
    }

    /**
     * Borrado lógico del registro *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $datos = [];
            $model = User::find($request->input('id_user'));
            if ($model) {
                if ($model->estatus != 9) {
                    return response()->json([
                        'success' => true,
                        'type'    => "success",
                        'message' => "User deleted successfully."
                    ]);
                } else {
                    throw new Exception("User already inactive.");
                }
            } else {
                throw new Exception("User doesn't exist.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'type'    => "warning",
                'message' => $e->getMessage()
            ]);
        }
    }
}
