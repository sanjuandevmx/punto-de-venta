<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as purchasesIndex } from '@/routes/purchases';
import {
    cancel as importCancel,
    confirm as importConfirm,
    update as importUpdate,
} from '@/routes/purchases/import';

type ProductOption = {
    id: number;
    name: string;
    sku: string | null;
    barcode: string | null;
    unit: string;
    sat_product_code: string | null;
};
type SupplierOption = { id: number; name: string; rfc: string | null };
type Concept = Record<string, any>;
type Payload = Record<string, any>;

const props = defineProps<{
    draft: {
        id: number;
        status: string;
        filename: string;
        original_xml_hash: string;
        original_payload: Payload;
        edited_payload: Payload;
    };
    suppliers: SupplierOption[];
    products: ProductOption[];
    canCreateProduct: boolean;
    canCreateSupplier: boolean;
    canConfirm: boolean;
    errors: Record<string, string[]>;
    prepared_total: number;
    original_total: number;
    sat_verification: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Compras', href: purchasesIndex() },
            { title: 'Revisar CFDI' },
        ],
    },
});

const edited = ref<Payload>(
    JSON.parse(JSON.stringify(props.draft.edited_payload)),
);
const differencesConfirmed = ref(false);

const money = (value: unknown): string => Number(value ?? 0).toFixed(2);

const lineTotal = (concept: Concept): number => {
    const quantity = Number(
        concept.commercial_quantity ?? concept.quantity ?? 0,
    );
    const unitPrice = Number(
        concept.unit_value ?? concept.original_unit_value ?? 0,
    );
    const discount = Number(concept.discount ?? 0);
    const net = Math.max(0, quantity * unitPrice - discount);

    return net * (1 + Number(concept.tax_rate ?? 0) / 100);
};

const preparedTotal = computed(() =>
    (edited.value.concepts ?? []).reduce(
        (sum: number, concept: Concept) => sum + lineTotal(concept),
        0,
    ),
);

const difference = computed(() =>
    round2(
        preparedTotal.value -
            Number(edited.value.total ?? props.original_total ?? 0),
    ),
);

const round2 = (value: number): number => Math.round(value * 100) / 100;

const save = (): void => {
    router.patch(importUpdate(props.draft.id).url, {
        edited_payload: edited.value,
    });
};

const confirm = (): void => {
    router.post(importConfirm(props.draft.id).url, {
        differences_confirmed: differencesConfirmed.value,
    });
};

const cancel = (): void => {
    router.delete(importCancel(props.draft.id).url);
};

const removeConcept = (index: number): void => {
    if (
        confirm(
            '¿Eliminar esta partida de la compra? El XML original se conserva.',
        )
    ) {
        edited.value.concepts.splice(index, 1);
    }
};
</script>

<template>
    <Head title="Revisar factura CFDI" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Revisar factura CFDI"
            :description="`${draft.filename} · XML original SHA-256 ${draft.original_xml_hash.slice(0, 12)}…`"
        />

        <div
            v-if="Object.keys(errors).length"
            class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200"
        >
            <p class="font-medium">
                Hay errores críticos que bloquean la confirmación:
            </p>
            <ul class="mt-2 list-disc pl-5">
                <li v-for="(messages, field) in errors" :key="field">
                    <strong>{{ field }}:</strong>
                    {{ (messages as string[]).join(' ') }}
                </li>
            </ul>
        </div>

        <div
            v-if="!sat_verification"
            class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            Validación estructural realizada. El estado fiscal ante el SAT no ha
            sido verificado en línea.
        </div>

        <!-- Section A -->
        <section class="space-y-4 rounded-xl border bg-background p-5">
            <h3 class="font-medium">A. Información general</h3>
            <div class="grid gap-4 md:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Proveedor</Label>
                    <select
                        v-model.number="edited.supplier_id"
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                    >
                        <option :value="null">Sin seleccionar</option>
                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{ supplier.name }} ({{ supplier.rfc }})
                        </option>
                    </select>
                </div>
                <div class="grid gap-2">
                    <Label>RFC emisor</Label>
                    <Input :model-value="edited.emitter?.rfc ?? ''" readonly />
                </div>
                <div class="grid gap-2">
                    <Label>Razón social</Label>
                    <Input :model-value="edited.emitter?.name ?? ''" readonly />
                </div>
                <div class="grid gap-2">
                    <Label>Serie</Label>
                    <Input v-model="edited.series" />
                </div>
                <div class="grid gap-2">
                    <Label>Folio</Label>
                    <Input v-model="edited.folio" />
                </div>
                <div class="grid gap-2">
                    <Label>UUID</Label>
                    <Input :model-value="edited.uuid" readonly />
                </div>
                <div class="grid gap-2">
                    <Label>Fecha emisión</Label>
                    <Input v-model="edited.issue_date" />
                </div>
                <div class="grid gap-2">
                    <Label>Moneda</Label>
                    <Input v-model="edited.currency" />
                </div>
                <div class="grid gap-2">
                    <Label>Tipo de cambio</Label>
                    <Input
                        v-model.number="edited.exchange_rate"
                        type="number"
                        step="0.000001"
                        min="0"
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Subtotal XML</Label>
                    <Input
                        v-model.number="edited.subtotal"
                        type="number"
                        step="0.01"
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Descuento global</Label>
                    <Input
                        v-model.number="edited.discount"
                        type="number"
                        step="0.01"
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Impuestos trasladados</Label>
                    <Input
                        v-model.number="edited.taxes_transferred"
                        type="number"
                        step="0.01"
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Impuestos retenidos</Label>
                    <Input
                        v-model.number="edited.taxes_withheld"
                        type="number"
                        step="0.01"
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Total original XML</Label>
                    <Input
                        v-model.number="edited.total"
                        type="number"
                        step="0.01"
                    />
                </div>
            </div>
        </section>

        <!-- Section B -->
        <section class="space-y-4 rounded-xl border bg-background p-5">
            <h3 class="font-medium">B. Productos de la factura</h3>
            <p v-if="canCreateProduct" class="text-sm text-muted-foreground">
                Los conceptos sin relacionar se marcan
                <strong>PRODUCTO SIN RELACIONAR</strong>. Relaciona un producto
                o usa la opción de productos para crear uno nuevo.
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-3 py-2 font-medium">
                                Descripción original
                            </th>
                            <th class="px-3 py-2 font-medium">Producto POS</th>
                            <th class="px-3 py-2 font-medium">SKU</th>
                            <th class="px-3 py-2 font-medium">Cant.</th>
                            <th class="px-3 py-2 font-medium">Unidad</th>
                            <th class="px-3 py-2 font-medium">Precio</th>
                            <th class="px-3 py-2 font-medium">Descuento</th>
                            <th class="px-3 py-2 font-medium">Neto</th>
                            <th class="px-3 py-2 font-medium">Impuesto %</th>
                            <th class="px-3 py-2 font-medium">Conv.</th>
                            <th class="px-3 py-2 font-medium">Total</th>
                            <th class="px-3 py-2 font-medium">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(concept, index) in edited.concepts"
                            :key="index"
                            class="border-b last:border-0"
                        >
                            <td class="min-w-[12rem] px-3 py-2">
                                {{ concept.description }}
                                <span
                                    class="block text-xs text-muted-foreground"
                                    >Clave SAT
                                    {{ concept.sat_product_code }}</span
                                >
                            </td>
                            <td class="min-w-[14rem] px-3 py-2">
                                <select
                                    v-model.number="concept.product_id"
                                    class="h-9 w-full rounded-md border border-input bg-background px-2 py-1 text-xs shadow-sm"
                                >
                                    <option :value="null">
                                        PRODUCTO SIN RELACIONAR
                                    </option>
                                    <option
                                        v-for="product in products"
                                        :key="product.id"
                                        :value="product.id"
                                    >
                                        {{ product.name }}
                                    </option>
                                </select>
                                <span
                                    v-if="!concept.product_id"
                                    class="block text-xs text-red-600"
                                    >PRODUCTO SIN RELACIONAR</span
                                >
                            </td>
                            <td class="px-3 py-2">
                                {{ concept.product_sku ?? '—' }}
                            </td>
                            <td class="px-3 py-2">
                                <Input
                                    v-model.number="concept.commercial_quantity"
                                    type="number"
                                    step="0.0001"
                                    min="0.0001"
                                    class="w-24"
                                />
                            </td>
                            <td class="px-3 py-2">
                                <Input v-model="concept.unit" class="w-24" />
                            </td>
                            <td class="px-3 py-2">
                                <Input
                                    v-model.number="concept.unit_value"
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    class="w-28"
                                />
                            </td>
                            <td class="px-3 py-2">
                                <Input
                                    v-model.number="concept.discount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-24"
                                />
                            </td>
                            <td class="px-3 py-2">
                                {{
                                    money(
                                        (concept.commercial_quantity ??
                                            concept.quantity ??
                                            0) *
                                            (concept.unit_value ?? 0) -
                                            (concept.discount ?? 0),
                                    )
                                }}
                            </td>
                            <td class="px-3 py-2">
                                <Input
                                    v-model.number="concept.tax_rate"
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    class="w-24"
                                />
                            </td>
                            <td class="px-3 py-2">
                                <Input
                                    v-model.number="concept.conversion_factor"
                                    type="number"
                                    step="0.000001"
                                    min="0.000001"
                                    class="w-24"
                                />
                            </td>
                            <td class="px-3 py-2 font-medium">
                                {{ money(lineTotal(concept)) }}
                            </td>
                            <td class="px-3 py-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="removeConcept(index)"
                                    >Quitar</Button
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section C -->
        <section class="space-y-3 rounded-xl border bg-background p-5">
            <h3 class="font-medium">C. Resumen de la compra</h3>
            <div class="space-y-1 text-sm">
                <div class="flex justify-between">
                    <span>Subtotal original XML</span
                    ><span>{{ money(draft.original_payload.subtotal) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Descuentos</span
                    ><span>{{ money(edited.discount) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Impuestos trasladados</span
                    ><span>{{ money(edited.taxes_transferred) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Impuestos retenidos</span
                    ><span>{{ money(edited.taxes_withheld) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Total original XML</span
                    ><span>{{ money(edited.total) }}</span>
                </div>
                <div class="flex justify-between font-semibold">
                    <span>Total compra preparada</span
                    ><span>{{ money(preparedTotal) }}</span>
                </div>
                <div
                    class="flex justify-between font-semibold"
                    :class="
                        Math.abs(difference) > 0.01
                            ? 'text-amber-700 dark:text-amber-300'
                            : ''
                    "
                >
                    <span>Diferencia</span><span>{{ money(difference) }}</span>
                </div>
            </div>

            <label
                v-if="Math.abs(difference) > 0.01"
                class="flex items-start gap-2 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <input
                    v-model="differencesConfirmed"
                    type="checkbox"
                    class="mt-1"
                />
                <span
                    >Revisé la diferencia contra el CFDI original y confirmo la
                    corrección manual.</span
                >
            </label>
        </section>

        <div class="flex flex-wrap gap-4">
            <Button variant="outline" @click="save">Guardar borrador</Button>
            <Button
                :disabled="!canConfirm || Object.keys(errors).length > 0"
                @click="confirm"
                >CONFIRMAR COMPRA</Button
            >
            <Button variant="ghost" @click="cancel"
                >Cancelar importación</Button
            >
        </div>
    </div>
</template>
