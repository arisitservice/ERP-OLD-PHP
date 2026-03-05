<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExportExcelComplementosPago implements FromCollection, WithMultipleSheets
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
     * Se generan las hojas de cálculo necesarias para el documento *
     *
     * @access public
     * @return array
     */
    public function sheets(): array
    {
        $sheets = [];
        $sheets[] = new ExportExcelComplementosPagoFormat($this->idCliente, $this->fechaInicio, $this->fechaFin);
        return $sheets;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        
    }
}
