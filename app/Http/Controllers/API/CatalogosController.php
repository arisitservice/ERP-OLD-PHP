<?php

namespace App\Http\Controllers\API;

use Auth;
use ErrorException;
use Exception;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use App\Http\Controllers\Controller;
use App\Models\Catalogo\CatAlmacen;
use App\Models\Catalogo\CatCliente;
use App\Models\Catalogo\CatMoneda;
use App\Models\Catalogo\CatMotivoCancela;
use App\Models\Catalogo\CatUnidadMedida;
use App\Models\Catalogo\CatProductoServ;
use App\Models\Catalogo\CatProveedor;
use App\Models\Catalogo\CatRegimenFiscal;
use App\Models\Catalogo\CatRol;
use App\Models\Catalogo\CatTiempoRetencion;
use App\Models\Catalogo\CatUsoFactura;
use App\Models\Catalogo\ClienteDetalle;

class CatalogosController extends Controller
{

    /**
     * Obtiene los almacénes.
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
    public function getAlmacenes(): \Illuminate\Http\Response
    {
        try {
            $almacenes = CatAlmacen::where('estatus', '<>', 9)
                                    ->orderBy('nombre', 'ASC')
                                    ->get();
            if ($almacenes->count() > 0) {
                return response([
                    'status' => true,
                    'data' => $almacenes
                ], 200);
            } else {
                throw new Exception("No se encontraron almacenes registrados");
            }
        } catch (Exception $e) {
            return response([
                'status' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Obtiene los clientes y su detalle.
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
    public function getClientes() : \Illuminate\Http\Response
    {
        try {
            $cliente = [];
            $clientes = CatCliente::select('id_cliente', 'nombre', 'access_app')
                                    ->where('estatus', '=', 1)
                                    ->where('access_app', 'BOTH')
                                    ->orWhere('access_app', 'ERP')
                                    ->orderBy('nombre', 'ASC')
                                    ->get();
            if ($clientes->count() > 0) {
                foreach ($clientes as $item) {
                    $cliente[] = [
                        'generales' => [
                            'id_cliente' => $item->id_cliente,
                            'nombre'     => $item->nombre,
                            'access_app' => $item->access_app
                        ],
                        'fiscales'  => !is_null($item->Fiscales) ? $item->Fiscales : "N/D",
                        'regimen'   => !is_null($item->Fiscales) ? $item->Fiscales->RegimenFiscal : "N/D"
                    ];
                }
                return response([
                    'success' => true,
                    'data'    => $cliente
                ], 200);
            } else {
                throw new Exception("No se encontraron clientes registrados.");
            }
        } catch (Exception $e) {
            return response([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtiene detalle del cliente.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function getCliente(Request $request) : \Illuminate\Http\Response
    {
        try {
            $cliente = CatCliente::where('id_cliente', $request->input('id_cliente'))
                                ->first();
            $clienteDetalle = ClienteDetalle::where('id_cliente', $request->input('id_cliente'))
                                            ->first();
            if ($cliente->count() > 0) {
                return response()->json([
                    'success'    => true,
                    'data'       => $clienteDetalle,
                    'access_app' => $cliente->access_app
                ]);
            } else {
                throw new Exception("No se encontró cliente registrado.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los régimenes fiscales *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRegimenesFiscales() : \Illuminate\Http\JsonResponse
    {
        try {
            $cat = CatRegimenFiscal::where('estatus', '=', 1)
                                    ->orderBy('clave_sat', 'ASC')
                                    ->get();
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $cat
                ]);
            } else {
                throw new Exception("No se encontraron registros.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los usos de factura CFDI *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUsoFactura() : \Illuminate\Http\JsonResponse
    {
        try {
            $cat = CatUsoFactura::where('estatus', '=', 1)
                                ->orderBy('descripcion', 'ASC')
                                ->get();
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $cat
                ]);
            } else {
                throw new Exception("No se encontraron registros.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los productos y servicios del catálogo *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProductos() : \Illuminate\Http\JsonResponse
    {
        try {
            $rows = [];
            $productos = CatProductoServ::where('estatus', '=', 1)
                                        ->orderBy('descripcion', 'ASC')
                                        ->get();
            if ($productos->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $productos
                ]);
            } else {
                throw new Exception("No se encontraron productos registrados.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene las unidades de medida del catálogo *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUnidadMedida() : \Illuminate\Http\JsonResponse
    {
        try {
            $rows = [];
            $unidades = CatUnidadMedida::where('estatus', '=', 1)
                                        ->orderBy('descripcion', 'ASC')
                                        ->get();
            if ($unidades->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $unidades
                ]);
            } else {
                throw new Exception("No se encontraron unidades registradas.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene las monedas del catálogo *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMonedas() : \Illuminate\Http\JsonResponse
    {
        try {
            $rows = [];
            $monedas = CatMoneda::where('estatus', '=', 1)
                                ->orderBy('descripcion', 'ASC')
                                ->get();
            if ($monedas->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $monedas
                ]);
            } else {
                throw new Exception("No se encontraron monedas registradas.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los motivo de cancelación del catálogo *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMotivosCancelacion() : \Illuminate\Http\JsonResponse
    {
        try {
            $motivos = CatMotivoCancela::where('estatus', '=', 1)
                                        ->orderBy('clave_sat', 'ASC')
                                        ->get();
            if ($motivos->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $motivos
                ]);
            } else {
                throw new Exception("No se encontraron motivos de cancelación registrados.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los registros del catálogo de proveedores *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProveedores() : \Illuminate\Http\JsonResponse
    {
        try {
            $rows = [];
            $cat = CatProveedor::where('estatus', '=', 1)
                                ->orderBy('nombre', 'ASC')
                                ->get();
            foreach ($cat as $item) {
                $rows[] = [
                    'id_proveedor' => $item->id_proveedor,
                    'nombre'       => $item->nombre,
                    'nombre_corto' => $item->nombre_corto,
                    'cliente'      => $item->Cliente,
                    'estatus'      => $item->getEstatus()
                ];
            }
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => [
                        'cat' => $rows
                    ]
                ]);
            } else {
                throw new Exception("No se encontraron proveedores registrados.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los productos del cliente y/o proveedor *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSupplierProducts(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            
            $prod = CatMaterial::select("id_cat_material", "codigo", "descripcion", "std_num_fardos", "stock")
                                ->where('estatus', '=', 1)
                                ->where('id_cliente', Auth::user()->id_cliente)
                                ->orderBy('descripcion', 'ASC');
            if (!is_null(Auth::user()->id_supplier)) {
                $prod = $prod->where('id_supplier', Auth::user()->id_supplier);  
            } else if (
                ($request->route('idSupplier') != "null" || $request->route('idSupplier') != "undefined") 
                && intval($request->route('idSupplier')) > 0
                )
            {
                $prod = $prod->where('id_supplier', $request->route('idSupplier'));
            }
            $prod = $prod->get(); 
            if ($prod->count() > 0) {
                $cat = [];
                foreach ($prod as $item) {
                    $cat[] = [
                        'id_cat_material'   => $item->id_cat_material,
                        'code'              => $item->codigo,
                        'description'       => $item->descripcion,
                        'description_u_qty' => $item->descripcion . " - Total " . $item->stock . " units qty",
                        'description_p_qty' => $item->descripcion . " - Total " . ($item->std_num_fardos > 0 ? 
                        ($item->stock / $item->std_num_fardos) : 1) . " pallets qty",
                        'std_num'           => $item->std_num_fardos,
                        'pallets'           => $item->std_num_fardos > 0 ? ($item->stock / $item->std_num_fardos) : 1,
                        'units'             => $item->stock
                    ];
                }
                return response()->json([
                    'success' => true,
                    'data'    => compact('cat')
                ]);
            } else {
                throw new Exception("No products were found.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Almacena cliente en el catálogo.
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function saveCliente(Request $request) : \Illuminate\Http\Response
    {
        try {
            $model = new CatCliente;
            $model->nombre = mb_strtoupper(trim($request->input('nombre')));
            $model->alias = substr(mb_strtoupper(trim($request->input('nombre'))), 0, 5);
            $model->access_app = $request->input('access_app') == 1 ? 'BOTH' : 'ERP';
            $model->capacidad_contratada = 0;
            $model->habilita_caducidad = 0;
            $model->estatus = 1;
            $model->created_by = Auth::user()->id;
            $model->created_at = Carbon::now();
            if ($model->save()) {
                $detalle = new ClienteDetalle;
                $detalle->id_cliente = $model->id_cliente;
                $detalle->tipo_servicio = 1;
                $detalle->rfc = mb_strtoupper($request->input('rfc'));
                $detalle->razon_social = mb_strtoupper($request->input('razon_social'));
                $detalle->codigo_postal = $request->input('codigo_postal');
                $detalle->id_regimen_fiscal = $request->input('sel_regimen_fiscal');
                $detalle->created_by = Auth::user()->id;
                $detalle->updated_at = Carbon::now();
                if ($detalle->save()) {
                    return response([
                        'success' => true,
                        'message' => "Se almacenó correctamente el cliente." 
                    ]);
                }
            } else {
                throw new ErrorException("Ocurrió un error al almacenar el nuevo cliente, intente nuevamente.");
            }
        } catch (ErrorException $e) {
            return response([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Actualiza los datos fiscales del cliente *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateCliente(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $model = ClienteDetalle::where('id_cliente', $request->input('id_cliente'))
                                    ->update([
                                        'rfc'               => mb_strtoupper(trim($request->input('rfc'))),
                                        'razon_social'      => mb_strtoupper(trim($request->input('razon_social'))),
                                        'codigo_postal'     => trim($request->input('codigo_postal')),
                                        'id_regimen_fiscal' => $request->input('sel_regimen_fiscal'),
                                        'updated_by'        => Auth::user()->id
                                    ]);
            if ($model) {
                return response()->json([
                    'success' => true,
                    'message' => "Se actualizaron correctamente los datos fiscales del cliente." 
                ]);
            } else {
                $model = ClienteDetalle::create([
                                        'id_cliente'        => $request->input('id_cliente'),
                                        'tipo_servicio'     => 1,
                                        'rfc'               => mb_strtoupper(trim($request->input('rfc'))),
                                        'razon_social'      => mb_strtoupper(trim($request->input('razon_social'))),
                                        'codigo_postal'     => trim($request->input('codigo_postal')),
                                        'id_regimen_fiscal' => $request->input('sel_regimen_fiscal'),
                                        'created_by'        => Auth::user()->id
                ]);
                if ($model->save()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Se actualizaron correctamente los datos fiscales del cliente." 
                    ]);
                } else {
                    throw new ErrorException("Ocurrió un error al actualizar los datos fiscales del cliente, " . 
                    "intente nuevamente.");
                }
            }
        } catch (ErrorException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los registros del catálogo de proveedores por cliente *
     * 
     * @access public
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProveedoresByIdCliente(Request $request) : \Illuminate\Http\JsonResponse
    {
        try {
            $cat = CatProveedor::where('estatus', '=', 1)
                                ->where('id_cliente', '=', $request->input('idCliente'))
                                ->orderBy('nombre', 'ASC')
                                ->get();
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => compact('cat')
                ]);
            } else {
                throw new Exception("No se encontraron proveedores registrados para este cliente.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los registros del catálogo de roles *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRoles() : \Illuminate\Http\JsonResponse
    {
        try {
            $cat = CatRol::where('estatus', '=', 1)
                        ->orderBy('nombre', 'ASC')
                        ->get();
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => compact('cat')
                ]);
            } else {
                throw new Exception("No se encontraron roles registrados.");
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Obtiene los registros del catálogo del tiempo de retención de un documento *
     * 
     * @access public
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTiempoRetencion() : \Illuminate\Http\JsonResponse
    {
        try {
            $cat = CatTiempoRetencion::select("id", "descripcion")
                                    ->where('estatus', '=', 1)
                                    ->orderBy('id', 'ASC')
                                    ->get();
            if ($cat->count() > 0) {
                return response()->json([
                    'success' => true,
                    'data'    => $cat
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
}
