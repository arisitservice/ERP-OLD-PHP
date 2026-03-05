<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" 
   xsi:schemaLocation="http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd" 
   Certificado="" Exportacion="01" Fecha="2024-05-16T22:30:59" Folio="01" FormaPago="03" LugarExpedicion="38110" MetodoPago="PUE" Moneda="MXN" NoCertificado="" Sello="" Serie="INV/2024/05" SubTotal="1.00" TipoCambio="1" TipoDeComprobante="I" Total="1.16" Version="4.0" 
>
   <cfdi:Emisor Nombre="ALMACENADORA VICA" RegimenFiscal="601" Rfc="AVI040607MF6" />
   <cfdi:Receptor DomicilioFiscalReceptor="55710" Nombre="ALFREDO RODRIGUEZ CARRILLO" RegimenFiscalReceptor="612" Rfc="ROCA840105AQ1" UsoCFDI="G03" />
   <cfdi:Conceptos>
      <cfdi:Concepto Cantidad="1.00" ClaveProdServ="80111711" ClaveUnidad="E48" Descripcion="Honorarios" Importe="1.00" NoIdentificacion="840105" ObjetoImp="02" Unidad="Unidad de servicio" ValorUnitario="1.00">
         <cfdi:Impuestos>
            <cfdi:Traslados>
               <cfdi:Traslado Base="1.00" Importe="0.16" Impuesto="002" TasaOCuota="0.160000" TipoFactor="Tasa" />
            </cfdi:Traslados>
         </cfdi:Impuestos>
      </cfdi:Concepto>
   </cfdi:Conceptos>
   <cfdi:Impuestos TotalImpuestosTrasladados="0.16">
      <cfdi:Traslados>
           <cfdi:Traslado Base="1.00" Importe="0.16" Impuesto="002" TasaOCuota="0.160000" TipoFactor="Tasa" />
      </cfdi:Traslados>
   </cfdi:Impuestos>
</cfdi:Comprobante>