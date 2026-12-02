<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;

class CfdiXmlParser
{
    /**
     * @return array<string, mixed>
     */
    public function parse(string $xml): array
    {
        if (trim($xml) === '' || ! str_contains($xml, 'Comprobante')) {
            throw ValidationException::withMessages(['xml' => 'El archivo no parece ser un CFDI.']);
        }

        if (preg_match('/<!ENTITY/i', $xml)) {
            throw ValidationException::withMessages(['xml' => 'No se permiten entidades externas en el XML.']);
        }

        libxml_use_internal_errors(true);

        if (function_exists('libxml_disable_entity_loader')) {
            libxml_disable_entity_loader(true);
        }

        $document = new DOMDocument;

        if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            $errors = array_map(fn ($error): string => trim($error->message), libxml_get_errors());
            libxml_clear_errors();

            throw ValidationException::withMessages([
                'xml' => 'XML no válido.'.(empty($errors) ? '' : ' '.implode(' ', array_slice($errors, 0, 3))),
            ]);
        }

        libxml_clear_errors();

        $root = $document->documentElement;

        if (! $root instanceof DOMElement) {
            throw ValidationException::withMessages(['xml' => 'No se encontró el nodo Comprobante.']);
        }

        if ($root->namespaceURI !== 'http://www.sat.gob.mx/cfd/4' || $root->localName !== 'Comprobante') {
            throw ValidationException::withMessages(['xml' => 'Solo se soporta CFDI 4.0 por ahora.']);
        }

        if ($root->getAttribute('Version') !== '4.0') {
            throw ValidationException::withMessages(['xml' => 'Solo se soporta CFDI 4.0 por ahora.']);
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $xpath->registerNamespace('tfd', 'http://www.sat.gob.mx/TimbreFiscalDigital');

        $emisor = $this->first($xpath, 'cfdi:Emisor', $root);
        $receptor = $this->first($xpath, 'cfdi:Receptor', $root);
        $timbre = $this->first($xpath, './/tfd:TimbreFiscalDigital', $root);

        if (! $emisor instanceof DOMElement || ! $receptor instanceof DOMElement) {
            throw ValidationException::withMessages(['xml' => 'Faltan Emisor o Receptor.']);
        }

        if (! $timbre instanceof DOMElement) {
            throw ValidationException::withMessages(['xml' => 'Falta TimbreFiscalDigital.']);
        }

        $concepts = [];

        foreach ($xpath->query('cfdi:Conceptos/cfdi:Concepto', $root) ?: [] as $concepto) {
            if (! $concepto instanceof DOMElement) {
                continue;
            }

            $concepts[] = $this->concept($xpath, $concepto);
        }

        if ($concepts === []) {
            throw ValidationException::withMessages(['xml' => 'La factura no contiene conceptos de compra.']);
        }

        $impuestos = $this->first($xpath, 'cfdi:Impuestos', $root);
        $uuid = $this->attribute($timbre, 'UUID');

        if ($uuid === '') {
            throw ValidationException::withMessages(['xml' => 'Falta UUID en TimbreFiscalDigital.']);
        }

        return [
            'version' => $this->attribute($root, 'Version'),
            'series' => $this->attribute($root, 'Serie'),
            'folio' => $this->attribute($root, 'Folio'),
            'uuid' => $uuid,
            'issue_date' => $this->attribute($root, 'Fecha'),
            'certification_date' => $this->attribute($timbre, 'FechaTimbrado'),
            'currency' => $this->attribute($root, 'Moneda') ?: 'MXN',
            'exchange_rate' => $this->number($this->attribute($root, 'TipoCambio') ?: '1'),
            'subtotal' => $this->number($this->attribute($root, 'SubTotal')),
            'discount' => $this->number($this->attribute($root, 'Descuento')),
            'taxes_transferred' => $impuestos instanceof DOMElement
                ? $this->number($this->attribute($impuestos, 'TotalImpuestosTrasladados'))
                : 0.0,
            'taxes_withheld' => $impuestos instanceof DOMElement
                ? $this->number($this->attribute($impuestos, 'TotalImpuestosRetenidos'))
                : 0.0,
            'total' => $this->number($this->attribute($root, 'Total')),
            'type' => $this->attribute($root, 'TipoDeComprobante'),
            'payment_method' => $this->attribute($root, 'MetodoPago'),
            'payment_form' => $this->attribute($root, 'FormaPago'),
            'expedition_place' => $this->attribute($root, 'LugarExpedicion'),
            'emitter' => [
                'rfc' => $this->attribute($emisor, 'Rfc'),
                'name' => $this->attribute($emisor, 'Nombre'),
                'tax_regime' => $this->attribute($emisor, 'RegimenFiscal'),
                'postal_code' => $this->attribute($emisor, 'CodigoPostal') ?: $this->attribute($emisor, 'DomicilioFiscalReceptor'),
            ],
            'receiver' => [
                'rfc' => $this->attribute($receptor, 'Rfc'),
                'name' => $this->attribute($receptor, 'Nombre'),
                'tax_regime' => $this->attribute($receptor, 'RegimenFiscalReceptor'),
                'postal_code' => $this->attribute($receptor, 'DomicilioFiscalReceptor'),
                'cfdi_use' => $this->attribute($receptor, 'UsoCFDI'),
            ],
            'timbre' => [
                'uuid' => $uuid,
                'certification_date' => $this->attribute($timbre, 'FechaTimbrado'),
                'rfc_prov_certif' => $this->attribute($timbre, 'RfcProvCertif'),
            ],
            'concepts' => $concepts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function concept(DOMXPath $xpath, DOMElement $concepto): array
    {
        $taxes = [];

        foreach ($xpath->query('cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado', $concepto) ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $taxes[] = [...$this->tax($node), 'kind' => 'traslado'];
            }
        }

        foreach ($xpath->query('cfdi:Impuestos/cfdi:Retenciones/cfdi:Retencion', $concepto) ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $taxes[] = [...$this->tax($node), 'kind' => 'retencion'];
            }
        }

        return [
            'sat_product_code' => $this->attribute($concepto, 'ClaveProdServ'),
            'product_identification' => $this->attribute($concepto, 'NoIdentificacion'),
            'description' => $this->attribute($concepto, 'Descripcion'),
            'quantity' => $this->number($this->attribute($concepto, 'Cantidad')),
            'sat_unit_code' => $this->attribute($concepto, 'ClaveUnidad'),
            'unit' => $this->attribute($concepto, 'Unidad'),
            'unit_value' => $this->number($this->attribute($concepto, 'ValorUnitario')),
            'amount' => $this->number($this->attribute($concepto, 'Importe')),
            'discount' => $this->number($this->attribute($concepto, 'Descuento')),
            'tax_object' => $this->attribute($concepto, 'ObjetoImp'),
            'taxes' => $taxes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tax(DOMElement $node): array
    {
        return [
            'base' => $this->number($this->attribute($node, 'Base')),
            'tax' => $this->attribute($node, 'Impuesto'),
            'factor_type' => $this->attribute($node, 'TipoFactor'),
            'rate' => $this->number($this->attribute($node, 'TasaOCuota')),
            'amount' => $this->number($this->attribute($node, 'Importe')),
        ];
    }

    private function first(DOMXPath $xpath, string $query, DOMElement $context): ?DOMElement
    {
        $nodes = $xpath->query($query, $context);

        if ($nodes === false) {
            return null;
        }

        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    private function attribute(DOMElement $node, string $name): string
    {
        return trim($node->getAttribute($name));
    }

    private function number(string $value): float
    {
        return (float) str_replace(',', '', $value ?: '0');
    }
}
