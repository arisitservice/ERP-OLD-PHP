<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd" Certificado="" 
Exportacion="01" Fecha="{{ $factura['cfdi']['fecha_alta'] }}" Folio="{{ $factura['cfdi']['id_cfdi'] }}" 
FormaPago="{{ $factura['cfdi']['forma_pago']['clave_sat'] }}" LugarExpedicion="38110" 
MetodoPago="{{ $factura['cfdi']['metodo_pago']['clave_sat'] }}" 
Moneda="{{ $factura['cfdi']['moneda']->clave_sat }}" 
NoCertificado="" Sello="" Serie="{{ $factura['cfdi']['serie'] }}" 
SubTotal="{{ number_format($factura['cfdi']['subtotal'],2,'.','') }}" 
TipoCambio="{{ $factura['cfdi']['tipo_cambio'] }}" TipoDeComprobante="{{ $factura['cfdi']['tipo_comprobante'] }}" 
Total="{{ number_format($factura['cfdi']['total'],2,'.','') }}" Version="4.0"
>
@if ($factura['cfdi']['tipo_comprobante'] == "E") 

   <cfdi:CfdiRelacionados TipoRelacion="01">
      <cfdi:CfdiRelacionado UUID="{{ $factura['cfdi']['relacionado'] }}" />
   </cfdi:CfdiRelacionados>
@endif

   <cfdi:Emisor Nombre="ALMACENADORA VICA" RegimenFiscal="601" Rfc="AVI040607MF6" />
   <cfdi:Receptor DomicilioFiscalReceptor="{{ $factura['cfdi']['cliente']->codigo_postal }}" 
      Nombre="{{ $factura['cfdi']['cliente']->razon_social }}" 
      RegimenFiscalReceptor="{{ $factura['cfdi']['regimen_fiscal']->clave_sat }}" 
      Rfc="{{ $factura['cfdi']['cliente']->rfc }}" 
      UsoCFDI="{{ $factura['cfdi']['uso_factura']->clave_sat }}" />
   <cfdi:Conceptos>
   @foreach ($factura['conceptos'] as $concepto)

      <cfdi:Concepto Cantidad="{{ number_format($concepto['cantidad'],2,'.','') }}" 
      ClaveProdServ="{{ $concepto['servicio']->clave_sat }}" ClaveUnidad="{{ $concepto['unidad_medida']->clave_sat }}" 
      Descripcion="{{ $concepto['descripcion'] }}" Importe="{{ number_format($concepto['importe'],2,'.','') }}" 
      NoIdentificacion="{{ $concepto['servicio']->clave_sat }}" ObjetoImp="{{ $factura['cfdi']['objeto_impuesto'] }}" 
      Unidad="{{ $concepto['unidad_medida']->descripcion }}" 
      ValorUnitario="{{ number_format($concepto['valor_unitario'],2,'.','') }}">
      @if ($factura['cfdi']['objeto_impuesto'] == "02")

         <cfdi:Impuestos>
            <cfdi:Traslados>
            @if ($concepto['traslado_iva'] > 0) 

               <cfdi:Traslado Base="{{ number_format($concepto['valor_unitario'] * $concepto['cantidad'],2,'.','') }}" 
                  Importe="{{ number_format(($concepto['valor_unitario'] * $concepto['cantidad']) * .16,2,'.','') }}" 
                  Impuesto="002" TasaOCuota="0.160000" TipoFactor="Tasa"/>
            @else

               <cfdi:Traslado Base="{{ number_format($concepto['valor_unitario'] * $concepto['cantidad'],2,'.','') }}" 
                  Impuesto="002" TipoFactor="Exento"/>
            @endif

            </cfdi:Traslados>
         </cfdi:Impuestos>
      @endif

      </cfdi:Concepto>
   @endforeach

   </cfdi:Conceptos>
@if ($factura['cfdi']['tipo_comprobante'] == "I") 

   <cfdi:Impuestos TotalImpuestosTrasladados="{{ number_format(($factura['cfdi']['total'] - $factura['cfdi']['subtotal']),2,'.','') }}">
      <cfdi:Traslados>
         @if ($concepto['traslado_iva'] > 0) 

            <cfdi:Traslado Base="{{ number_format($factura['cfdi']['subtotal'],2,'.','') }}" 
            Importe="{{ number_format(($factura['cfdi']['total'] - $factura['cfdi']['subtotal']),2,'.','') }}" 
            Impuesto="002" TasaOCuota="0.160000" TipoFactor="Tasa" />
         @else

            <cfdi:Traslado Base="{{ number_format($factura['cfdi']['subtotal'],2,'.','') }}" 
            Impuesto="002" TipoFactor="Exento" />
         @endif
         
      </cfdi:Traslados>
   </cfdi:Impuestos>
@endif

@if ($factura['cfdi']['tipo_comprobante'] == "E" && $factura['cfdi']['objeto_impuesto'] == "02")

   <cfdi:Impuestos TotalImpuestosTrasladados="{{ number_format(($factura['cfdi']['total'] - $factura['cfdi']['subtotal']),2,'.','') }}">
      <cfdi:Traslados>
         @if ($concepto['traslado_iva'] > 0) 

            <cfdi:Traslado Base="{{ number_format($factura['cfdi']['subtotal'],2,'.','') }}" 
            Importe="{{ number_format(($factura['cfdi']['total'] - $factura['cfdi']['subtotal']),2,'.','') }}" 
            Impuesto="002" TasaOCuota="0.160000" TipoFactor="Tasa" />
         @else

            <cfdi:Traslado Base="{{ number_format($factura['cfdi']['subtotal'],2,'.','') }}" 
            Impuesto="002" TipoFactor="Exento" />
         @endif
         
      </cfdi:Traslados>
   </cfdi:Impuestos>
@endif

@if ($factura['cfdi']['notas'] != "")

   <cfdi:Addenda>
      <add:requestForPayment xmlns:add="https://mexico.e-factura.net/docs/MX" DeliveryDate="{{ date('Y-m-d') }}" contentVersion="1.3.1" documentStatus="ORIGINAL" documentStructureVersion="AMC7.1" type="SimpleInvoiceType" xsi:schemaLocation="https://mexico.e-factura.net/docs/MX https://mexico.e-factura.net/docs/MX/seresMX32.xsd">
         <add:specialInstruction code="PUR">
            <add:text>{{ $factura['cfdi']['notas'] }}</add:text>
         </add:specialInstruction>
      </add:requestForPayment>
   </cfdi:Addenda>
@endif

</cfdi:Comprobante>