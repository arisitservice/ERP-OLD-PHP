<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:pago20="http://www.sat.gob.mx/Pagos20" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" Certificado="" Fecha="{{ $comprobante['cfdi']['fecha_alta'] }}" Serie="{{ $comprobante['cfdi']['serie_comp'] }}" Folio="{{ $comprobante['cfdi']['folio'] }}" LugarExpedicion="38110" Moneda="XXX" NoCertificado="" Sello="" SubTotal="0" TipoDeComprobante="P" Exportacion="01" Total="0" Version="4.0" xsi:schemaLocation="http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd http://www.sat.gob.mx/Pagos20 http://www.sat.gob.mx/sitio_internet/cfd/Pagos/Pagos20.xsd">
    <cfdi:Emisor Nombre="ALMACENADORA VICA" RegimenFiscal="601" Rfc="AVI040607MF6" />
    <cfdi:Receptor DomicilioFiscalReceptor="{{ $comprobante['cliente']->codigo_postal }}" Nombre="{{ $comprobante['cliente']->razon_social }}" RegimenFiscalReceptor="{{ $comprobante['cfdi']['regimen_fiscal']->clave_sat }}" Rfc="{{ $comprobante['cliente']->rfc }}" UsoCFDI="CP01" />
    <cfdi:Conceptos>
        <cfdi:Concepto Cantidad="1" ClaveProdServ="84111506" ClaveUnidad="ACT" Descripcion="Pago" Importe="0" ObjetoImp="01" 
        ValorUnitario="0">
        </cfdi:Concepto>
    </cfdi:Conceptos>
    <cfdi:Complemento>
        <pago20:Pagos Version="2.0">
            @if ($comprobante['cfdi']['objeto_impuesto'] == "02")

            <pago20:Totales TotalTrasladosBaseIVA16="{{ $comprobante['cfdi']['total_traslado_base_iva'] }}" 
            TotalTrasladosImpuestoIVA16="{{ $comprobante['cfdi']['total_traslado_impuesto_iva'] }}" 
            MontoTotalPagos="{{ $comprobante['cfdi']['monto_total_pagos'] }}"/>
            @else

            <pago20:Totales MontoTotalPagos="{{ $comprobante['cfdi']['monto_total_pagos'] }}"/>
            @endif

        @foreach ($comprobante['pagos'] as $pago)

            <pago20:Pago FechaPago="{{ $pago['fecha_pago'] }}" FormaDePagoP="{{ $pago['forma_pago'] }}" MonedaP="{{ $pago['moneda']->clave_sat }}" TipoCambioP="{{ $pago['tipo_cambio'] }}" Monto="{{ $pago['monto'] }}">
                <pago20:DoctoRelacionado Folio="{{ $pago['folio'] }}" IdDocumento="{{ $pago['uuid'] }}" ImpPagado="{{ $pago['importe_pagado'] }}" ImpSaldoAnt="{{ $pago['importe_saldo_anterior'] }}" ImpSaldoInsoluto="{{ $pago['importe_saldo_insoluto'] }}" MonedaDR="{{ $pago['moneda']->clave_sat }}" EquivalenciaDR="{{ $pago['equivalencia_dr'] }}" NumParcialidad="{{ $pago['num_parcialidad'] }}"{{ $pago['serie_p'] != "" ? 'Serie="' . $pago['serie_p'] . '"' : "" }} ObjetoImpDR="{{ $pago['objeto_impuesto'] }}">
                @if ($pago['objeto_impuesto'] == "02")

                   <pago20:ImpuestosDR>
                        <pago20:TrasladosDR>
                            <pago20:TrasladoDR BaseDR="{{ $pago['base_dr'] }}" ImpuestoDR="002" TipoFactorDR="Tasa" TasaOCuotaDR="0.160000" 
                            ImporteDR="{{ $pago['importe_dr'] }}"/>
                        </pago20:TrasladosDR>
                    </pago20:ImpuestosDR>
                @endif

                </pago20:DoctoRelacionado>
                @if ($pago['objeto_impuesto'] == "02")

                <pago20:ImpuestosP>
                    <pago20:TrasladosP>
                       <pago20:TrasladoP BaseP="{{ $pago['base_p'] }}" ImpuestoP="002" TipoFactorP="Tasa" 
                       TasaOCuotaP="0.160000" ImporteP="{{ $pago['importe_p'] }}"/>
                    </pago20:TrasladosP>
                </pago20:ImpuestosP>
                @endif

            </pago20:Pago>
        @endforeach

        </pago20:Pagos>
    </cfdi:Complemento>
</cfdi:Comprobante>