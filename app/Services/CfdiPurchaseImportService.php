<?php

namespace App\Services;

use App\Models\CfdiImportAudit;
use App\Models\CfdiPurchaseDraft;
use App\Models\Product;
use App\Models\ProductUnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseCfdi;
use App\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CfdiPurchaseImportService
{
    public function __construct(
        private readonly CfdiXmlParser $parser,
        private readonly CfdiProductMatcher $matcher,
        private readonly PurchaseService $purchases,
    ) {}

    public function process(UploadedFile $file, int $userId): CfdiPurchaseDraft
    {
        if (! $file->isValid() || ! str_ends_with(strtolower($file->getClientOriginalExtension()), 'xml')) {
            throw ValidationException::withMessages(['xml' => 'Debes subir un archivo XML válido.']);
        }

        $maxBytes = (int) config('cfdi.max_xml_bytes', 2 * 1024 * 1024);

        if ($file->getSize() > $maxBytes) {
            throw ValidationException::withMessages(['xml' => "El XML supera el límite de {$maxBytes} bytes."]);
        }

        $xml = $file->getContent();
        $hash = hash('sha256', $xml);
        $payload = $this->parser->parse($xml);

        $path = 'cfdi-imports/'.Str::uuid()->toString().'.xml';
        Storage::disk('local')->put($path, $xml);

        $payload = $this->enrichPayload($payload);

        // Structural checks; product linking can still be corrected in review.
        $this->validatePayload($payload, includeDuplicate: true, forConfirm: false);

        return CfdiPurchaseDraft::create([
            'user_id' => $userId,
            'status' => 'draft',
            'original_payload' => $payload,
            'edited_payload' => $payload,
            'original_xml_path' => $path,
            'original_xml_hash' => $hash,
            'filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'cfdi_uuid' => $payload['uuid'] ?? null,
            'cfdi_series' => $payload['series'] ?? null,
            'cfdi_folio' => $payload['folio'] ?? null,
            'supplier_id' => $payload['supplier_id'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $editedPayload
     */
    public function saveDraft(CfdiPurchaseDraft $draft, array $editedPayload, int $userId): void
    {
        $old = $draft->edited_payload;

        $draft->update(['edited_payload' => $editedPayload]);

        CfdiImportAudit::create([
            'cfdi_purchase_draft_id' => $draft->id,
            'user_id' => $userId,
            'action' => 'edited',
            'field' => null,
            'old_value' => $old,
            'new_value' => $editedPayload,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    public function confirm(CfdiPurchaseDraft $draft, int $userId, array $payment): Purchase
    {
        return DB::transaction(function () use ($draft, $userId, $payment): Purchase {
            /** @var CfdiPurchaseDraft $locked */
            $locked = CfdiPurchaseDraft::query()->whereKey($draft->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'confirmed' && $locked->purchase_id) {
                return Purchase::query()->whereKey($locked->purchase_id)->firstOrFail();
            }

            $payload = $locked->edited_payload;

            $this->validatePayload($payload, includeDuplicate: true);

            $uuid = (string) $payload['uuid'];
            $existing = Purchase::where('cfdi_uuid', $uuid)->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'xml' => 'ESTA FACTURA YA FUE IMPORTADA O REGISTRADA.',
                    'existing' => [
                        'folio' => $existing->folio,
                        'supplier' => $existing->supplier->name,
                        'date' => $existing->purchase_date->toDateString(),
                        'status' => $existing->status,
                    ],
                ]);
            }

            $supplierId = $payload['supplier_id'] ?? null;

            if (! $supplierId) {
                throw ValidationException::withMessages(['supplier_id' => 'Selecciona o crea un proveedor antes de confirmar.']);
            }

            $items = $this->preparedItems($payload);
            $originalTotal = (float) ($payload['total'] ?? 0);
            $preparedTotal = $this->preparedTotal($items);
            $difference = round($preparedTotal - $originalTotal, 2);

            if (abs($difference) > 0.01 && ! filter_var($payment['differences_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                throw ValidationException::withMessages([
                    'differences_confirmed' => 'La compra corregida difiere del total del CFDI; revísala y confirma explícitamente la corrección.',
                ]);
            }

            $folio = $this->purchaseFolio($payload, $uuid);

            $purchase = $this->purchases->create([
                'folio' => $folio,
                'supplier_id' => $supplierId,
                'purchase_date' => Str::substr((string) ($payload['issue_date'] ?? now()->toDateString()), 0, 10),
                'currency' => (string) ($payload['currency'] ?? config('pos.currency', 'MXN')),
                'exchange_rate' => (float) ($payload['exchange_rate'] ?? 1),
                'notes' => 'Importado desde CFDI '.$uuid,
                'items' => $items,
            ], $userId, [
                'cfdi_uuid' => $uuid,
                'cfdi_version' => $payload['version'] ?? '4.0',
                'cfdi_series' => $payload['series'] ?? null,
                'cfdi_folio' => $payload['folio'] ?? null,
                'cfdi_original_total' => (string) ($payload['total'] ?? '0'),
                'xml_file_path' => $locked->original_xml_path,
                'xml_file_hash' => $locked->original_xml_hash,
                'import_source' => 'cfdi_xml',
                'imported_by' => $userId,
                'imported_at' => now(),
            ]);

            PurchaseCfdi::create([
                'purchase_id' => $purchase->id,
                'version' => (string) ($payload['version'] ?? '4.0'),
                'series' => $payload['series'] ?? null,
                'folio' => $payload['folio'] ?? null,
                'uuid' => $uuid,
                'issue_date' => $payload['issue_date'] ?? null,
                'certification_date' => $payload['certification_date'] ?? null,
                'currency' => (string) ($payload['currency'] ?? 'MXN'),
                'exchange_rate' => (float) ($payload['exchange_rate'] ?? 1),
                'subtotal' => (float) ($payload['subtotal'] ?? 0),
                'discount' => (float) ($payload['discount'] ?? 0),
                'taxes_transferred' => (float) ($payload['taxes_transferred'] ?? 0),
                'taxes_withheld' => (float) ($payload['taxes_withheld'] ?? 0),
                'original_total' => $originalTotal,
                'type' => (string) ($payload['type'] ?? 'I'),
                'payment_method' => $payload['payment_method'] ?? null,
                'payment_form' => $payload['payment_form'] ?? null,
                'expedition_place' => $payload['expedition_place'] ?? null,
                'emitter_rfc' => (string) ($payload['emitter']['rfc'] ?? ''),
                'emitter_name' => $payload['emitter']['name'] ?? null,
                'emitter_tax_regime' => $payload['emitter']['tax_regime'] ?? null,
                'emitter_postal_code' => $payload['emitter']['postal_code'] ?? null,
                'receiver_rfc' => $payload['receiver']['rfc'] ?? null,
                'receiver_name' => $payload['receiver']['name'] ?? null,
                'receiver_tax_regime' => $payload['receiver']['tax_regime'] ?? null,
                'receiver_postal_code' => $payload['receiver']['postal_code'] ?? null,
                'cfdi_use' => $payload['receiver']['cfdi_use'] ?? null,
                'original_payload' => $locked->original_payload,
                'edited_payload' => $payload,
            ]);

            CfdiImportAudit::create([
                'cfdi_purchase_draft_id' => $locked->id,
                'purchase_id' => $purchase->id,
                'user_id' => $userId,
                'action' => 'confirmed',
                'field' => null,
                'old_value' => $locked->original_payload,
                'new_value' => $payload,
            ]);

            $locked->update([
                'status' => 'confirmed',
                'supplier_id' => $supplierId,
                'purchase_id' => $purchase->id,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            return $purchase;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, array<int, string>>
     */
    public function validationErrors(array $payload): array
    {
        try {
            $this->validatePayload($payload, includeDuplicate: true);

            return [];
        } catch (ValidationException $e) {
            return $e->errors();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    public function preparedItems(array $payload): array
    {
        $concepts = $payload['concepts'] ?? [];
        $items = [];

        foreach ($concepts as $concept) {
            $productId = $concept['product_id'] ?? null;

            if (! $productId) {
                continue;
            }

            $commercialQuantity = (float) ($concept['commercial_quantity'] ?? $concept['quantity'] ?? 0);
            $factor = (float) ($concept['conversion_factor'] ?? 1) ?: 1.0;
            $inventoryQuantity = (int) round($commercialQuantity * $factor);

            $items[] = [
                'product_id' => $productId,
                'quantity' => $commercialQuantity,
                'unit_cost' => (float) ($concept['unit_value'] ?? $concept['original_unit_value'] ?? 0),
                'discount_amount' => (float) ($concept['discount'] ?? 0),
                'tax_rate' => (float) ($concept['tax_rate'] ?? 0),
                'original_description' => $concept['description'] ?? null,
                'sat_product_code' => $concept['sat_product_code'] ?? null,
                'product_identification' => $concept['product_identification'] ?? null,
                'original_unit' => $concept['unit'] ?? null,
                'sat_unit_code' => $concept['sat_unit_code'] ?? null,
                'original_quantity' => (float) ($concept['quantity'] ?? 0),
                'original_unit_value' => (float) ($concept['original_unit_value'] ?? $concept['unit_value'] ?? 0),
                'original_amount' => (float) ($concept['original_amount'] ?? $concept['amount'] ?? 0),
                'original_discount' => (float) ($concept['original_discount'] ?? $concept['discount'] ?? 0),
                'original_tax_breakdown' => $concept['original_tax_breakdown'] ?? $concept['taxes'] ?? [],
                'commercial_quantity' => $commercialQuantity,
                'inventory_unit' => $concept['inventory_unit'] ?? null,
                'inventory_quantity' => $inventoryQuantity,
                'conversion_factor' => $factor,
                'original_payload' => $concept,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function preparedTotal(array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            $amount = round(((float) $item['quantity']) * ((float) $item['unit_cost']), 2);
            $amount = round($amount - ((float) $item['discount_amount']), 2);
            $total += round($amount * (1 + ((float) $item['tax_rate'] / 100)), 2);
        }

        return round($total, 2);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function purchaseFolio(array $payload, string $uuid): string
    {
        $series = trim((string) ($payload['series'] ?? ''));
        $number = trim((string) ($payload['folio'] ?? ''));
        $base = trim(($series !== '' ? $series.'-' : '').$number, '-');

        if ($base === '') {
            $base = 'CFDI-'.Str::upper(Str::substr($uuid, 0, 8));
        }

        $folio = $base;
        $suffix = 2;

        while (Purchase::where('folio', $folio)->exists()) {
            $folio = $base.'-'.$suffix++;
        }

        return $folio;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validatePayload(array $payload, bool $includeDuplicate = false, bool $forConfirm = true): void
    {
        $errors = [];

        if (($payload['type'] ?? '') !== 'I') {
            $errors['type'][] = 'Solo se aceptan CFDI tipo I (ingreso) para compras; P, E y T no se tratan como factura ordinaria.';
        }

        if (trim((string) ($payload['emitter']['rfc'] ?? '')) === '') {
            $errors['emitter.rfc'][] = 'Falta RFC del emisor.';
        }

        $configuredRfc = trim((string) config('pos.company_rfc', ''));
        $receiverRfc = trim((string) ($payload['receiver']['rfc'] ?? ''));

        if ($configuredRfc !== '' && $receiverRfc !== '' && Str::upper($receiverRfc) !== Str::upper($configuredRfc)) {
            $errors['receiver.rfc'][] = 'El RFC receptor no corresponde a la empresa configurada; revisa antes de continuar.';
        }

        if ($receiverRfc === '') {
            $errors['receiver.rfc'][] = 'Falta RFC del receptor.';
        }

        if (trim((string) ($payload['uuid'] ?? '')) === '') {
            $errors['uuid'][] = 'Falta UUID del CFDI.';
        }

        if (empty($payload['concepts']) || ! is_array($payload['concepts'])) {
            $errors['concepts'][] = 'La factura no contiene conceptos.';
        }

        foreach (($payload['concepts'] ?? []) as $index => $concept) {
            $prefix = "concepts.{$index}";

            if ($forConfirm && ! isset($concept['product_id'])) {
                $errors["{$prefix}.product_id"][] = 'PRODUCTO SIN RELACIONAR.';
            }

            if ((float) ($concept['quantity'] ?? 0) <= 0) {
                $errors["{$prefix}.quantity"][] = 'Cantidad inválida.';
            }

            if ((float) ($concept['unit_value'] ?? 0) < 0) {
                $errors["{$prefix}.unit_value"][] = 'Valor unitario inválido.';
            }

            if ($forConfirm && array_key_exists('conversion_available', $concept) && ! $concept['conversion_available'] && (float) ($concept['conversion_factor'] ?? 0) <= 0) {
                $errors["{$prefix}.conversion_factor"][] = 'Define una conversión de unidad válida antes de confirmar.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($includeDuplicate && ! empty($payload['uuid'])) {
            $uuid = (string) $payload['uuid'];

            if (Purchase::where('cfdi_uuid', $uuid)->exists()
                || CfdiPurchaseDraft::where('status', 'confirmed')->where('cfdi_uuid', $uuid)->exists()) {
                throw ValidationException::withMessages([
                    'xml' => 'ESTA FACTURA YA FUE IMPORTADA O REGISTRADA.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function enrichPayload(array $payload): array
    {
        $products = Product::where('active', true)->get();
        $concepts = [];

        foreach (($payload['concepts'] ?? []) as $concept) {
            $product = $this->matcher->match($concept, $products);

            if ($product) {
                $concept['product_id'] = $product->id;
                $concept['product_name'] = $product->name;
                $concept['product_sku'] = $product->sku;
            } else {
                $concept['product_id'] = null;
                $concept['product_name'] = null;
                $concept['product_sku'] = null;
            }

            $concept['suggestions'] = $this->matcher->suggestions($concept, $products);

            $originalUnit = (string) ($concept['unit'] ?: $concept['sat_unit_code'] ?: ($product ? $product->unit : 'pza'));
            $factor = $this->conversionFactor($product, $originalUnit);
            $concept['conversion_factor'] = $factor;
            $concept['conversion_available'] = $factor !== null;
            $concept['inventory_unit'] = $product ? $product->unit : $originalUnit;

            $concept['original_unit_value'] = $concept['unit_value'] ?? 0;
            $concept['commercial_quantity'] = $concept['quantity'] ?? 0;

            $taxes = is_array($concept['taxes'] ?? null) ? $concept['taxes'] : [];
            $taxAmount = 0.0;
            $taxRate = 0.0;

            foreach ($taxes as $tax) {
                if (! is_array($tax) || ($tax['kind'] ?? '') !== 'traslado') {
                    continue;
                }

                $taxAmount += (float) ($tax['amount'] ?? 0);

                if (($tax['factor_type'] ?? '') === 'Tasa') {
                    $taxRate += ((float) ($tax['rate'] ?? 0)) * 100;
                }
            }

            if ($taxRate === 0.0) {
                $net = max(0.0001, ((float) ($concept['amount'] ?? 0)) - ((float) ($concept['discount'] ?? 0)));
                $taxRate = round($taxAmount / $net * 100, 4);
            }

            $concept['tax_amount'] = $taxAmount;
            $concept['tax_rate'] = $taxRate;
            $concept['original_tax_breakdown'] = $concept['taxes'] ?? [];

            $concepts[] = $concept;
        }

        $payload['concepts'] = $concepts;

        $supplier = Supplier::whereRaw('lower(rfc) = lower(?)', [trim((string) ($payload['emitter']['rfc'] ?? ''))])
            ->first();

        if ($supplier) {
            $payload['supplier_id'] = $supplier->id;
            $payload['supplier_name'] = $supplier->name;
        } else {
            $payload['supplier_id'] = null;
        }

        return $payload;
    }

    private function conversionFactor(?Product $product, string $originalUnit): ?float
    {
        if (! $product) {
            return null;
        }

        if (strcasecmp($originalUnit, (string) $product->unit) === 0) {
            return 1.0;
        }

        $aliases = [
            'pza' => ['pieza', 'piezas', 'unidad', 'unidades', 'h87'],
            'kg' => ['kilogramo', 'kilogramos', 'kgm'],
            'litro' => ['litros', 'ltr'],
            'caja' => ['cajas'],
        ];

        foreach ($aliases[strtolower((string) $product->unit)] ?? [] as $alias) {
            if (strcasecmp($originalUnit, $alias) === 0) {
                return 1.0;
            }
        }

        $conversion = ProductUnitConversion::where('product_id', $product->id)
            ->where('from_unit', $originalUnit)
            ->where('to_unit', $product->unit)
            ->first();

        return $conversion && (float) $conversion->factor > 0
            ? (float) $conversion->factor
            : null;
    }
}
