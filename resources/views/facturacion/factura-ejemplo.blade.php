<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" Certificado="" Exportacion="01" Fecha="2024-05-16T12:40:50" Folio="21" FormaPago="01" LugarExpedicion="38110" MetodoPago="PUE" Moneda="MXN" NoCertificado="" Sello="" Serie="CFDI40ICA" SubTotal="1000.00" TipoCambio="1" TipoDeComprobante="I" Total="1160.00" Version="4.0" xsi:schemaLocation="http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd">
   <cfdi:Emisor Nombre="ALMACENADORA VICA" RegimenFiscal="601" Rfc="AVI040607MF6" />
   <cfdi:Receptor DomicilioFiscalReceptor="55710" Nombre="ALFREDO RODRIGUEZ CARRILLO" RegimenFiscalReceptor="612" Rfc="ROCA840105AQ1" UsoCFDI="G03" />
   <cfdi:Conceptos>
      <cfdi:Concepto ClaveProdServ="80111711" Cantidad="2.00" ClaveUnidad="E48" Unidad="Unidad de servicio" Descripcion="Servicio Hosting - Soporte - Backup - Diciembre 2023 y Enero 2024" ValorUnitario="500" Importe="1000.00" ObjetoImp="02">
         <cfdi:Impuestos>
            <cfdi:Traslados>
               <cfdi:Traslado Base="1000.00" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="160.00" />
            </cfdi:Traslados>
         </cfdi:Impuestos>
      </cfdi:Concepto>
   </cfdi:Conceptos>
   <cfdi:Impuestos TotalImpuestosTrasladados="160.00">
    <cfdi:Traslados>
      <cfdi:Traslado Base="1000.00" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="160.00" />
    </cfdi:Traslados>
   </cfdi:Impuestos>
</cfdi:Comprobante>