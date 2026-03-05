<?php

namespace App\Exports;

use Auth;
use ErrorException;
use Exception;
use Carbon\Carbon;
use App\Models\Catalogo\CatCliente;
use App\Models\Facturacion\Cfdi;
use App\Models\Facturacion\CfdiConcepto;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\BeforeExport;
use Maatwebsite\Excel\Events\BeforeWriting;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ExportExcelComplementosPagoFormat implements WithHeadings, FromArray
{
	use Exportable;

    private $idCliente;
    private $fechaInicio;
    private $fechaFin;

    public function __construct($idCliente, $fechaInicio, $fechaFin)
    {
        $this->idCliente = $idCliente;
        $this->fechaInicio = $fechaInicio;
        $this->fechaFin = $fechaFin;
    }

    /**
     * Genera el título de la pestaña del libro de Excel *
     *
     * @access public
     * @return string
     */
    public function title(): string
    {
        return 'EXCEL';
    }

    /**
     * Genera los encabezados del documento de Excel *
     *
     * @access public
     * @return array
     */
    public function headings(): array
    {
        return ["Folio", "Folio Fiscal", "Cliente", "Monto Pagado", "Moneda", "Fecha", "Estatus", "Estatus Pago"];
    }

    /**
     * Obtiene los datos para el llenado de la hoja *
     *
     * @access public
     * @return array
     */
    public function array(): array
    {
        $rows = [];
        $clients = [];
        $fechaI = explode("-", $this->fechaInicio);
        $fechaInicio = $fechaI[2] . $fechaI[1] . $fechaI[0];
        $fechaF = explode("-", $this->fechaFin);
        $fechaFin = $fechaF[2] . $fechaF[1] . $fechaF[0];
        $clientes = CatCliente::where('estatus', '<>', 9)
                                ->get();
        foreach ($clientes as $item) {
            $clients[$item->id_cliente] = $item->nombre;
        }
        $data = Cfdi::select("cfdi.id_cfdi", "cfdi.uuid", "cfdi.id_cliente", "cfdi.created_at", 
                        DB::raw('YEAR(cfdi.created_at) AS year'), DB::raw('MONTH(cfdi.created_at) AS mes'),
                        'cfdi.estatus', 'cfdi.estatus_timbrado', 'cfdi.estatus_pago', 'cfdi.id_moneda');
        if ($this->idCliente != 0) {
            $data = $data->where('cfdi.id_cliente', $this->idCliente);
        }
        $data = $data->where('cfdi.estatus', 2)
                    ->where('cfdi.tipo_comprobante', "P")
                    ->whereBetween('cfdi.created_at', [$fechaInicio, $fechaFin])
                    ->orderBy('cfdi.updated_at', 'DESC')
                    ->get();
        if (!is_null($data)) {
            foreach ($data as $item) {
                $rows[] = [
                    'folio' => "CP/" . $item->year . "/" . $item->mes . "/" . $item->id_cfdi,
                    'folio_fiscal' => $item->uuid,
                    'cliente' => $clients[$item->id_cliente],
                    'monto' => $item->getMontoPago(),
                    'moneda' => $item->Moneda->descripcion,
                    'fecha' => $item->created_at,
                    'estatus' => $item->getEstatusTimbrado()['label'],
                    'estatus_pago' => $item->getEstatusPago()['label']
                ];
            }
        }
        return $rows;
    }
}
