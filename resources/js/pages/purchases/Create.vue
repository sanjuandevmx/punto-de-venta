<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { quick, search as searchProducts } from '@/routes/products';
import {
    importMethod as importXml,
    index as purchasesIndex,
    store,
} from '@/routes/purchases';
import { create as createSupplier } from '@/routes/suppliers';
import type {
    PurchaseCartItem,
    PurchaseProductOption,
    Supplier,
} from '@/types';

type SearchFieldMap = Record<string, string>;
type ProductSearchResponse = {
    products: PurchaseProductOption[];
    fields: SearchFieldMap;
};
type CartRow = PurchaseCartItem & {
    uid: number;
    search: string;
    results: PurchaseProductOption[];
    open: boolean;
    loading: boolean;
    active: number;
};

const props = withDefaults(
    defineProps<{
        suppliers: Supplier[];
        taxRates: number[];
        productSearchFields?: SearchFieldMap;
    }>(),
    {
        productSearchFields: () => ({
            name: 'Nombre',
            sku: 'SKU',
            description: 'Descripción',
            unit: 'Unidad',
        }),
    },
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Compras', href: purchasesIndex() },
            { title: 'Nueva compra' },
        ],
    },
});

const { can } = usePermissions();
const canCreateProduct = can('products.create');

const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60_000)
    .toISOString()
    .slice(0, 10);

let nextUid = 1;

const newRow = (): CartRow => ({
    uid: nextUid++,
    product_id: null,
    quantity: 1,
    unit_cost: 0,
    discount_amount: 0,
    tax_rate: 0,
    search: '',
    results: [],
    open: false,
    loading: false,
    active: 0,
});

const form = useForm({
    folio: '',
    supplier_id: props.suppliers[0]?.id ?? null,
    purchase_date: today,
    notes: '',
    items: [newRow()] as CartRow[],
});

const productForm = useForm({
    name: '',
    sku: '',
    barcode: '',
    unit: 'pza',
    cost: 0,
    price: '',
    description: '',
    active: true,
});

const quickCreateOpen = ref(false);
const quickCreating = ref(false);
const quickTarget = ref<CartRow | null>(null);
const quickError = ref('');
const searchError = ref('');
const searchTimers = new Map<number, number>();

const displayedFields = ['name', 'sku', 'description', 'unit'];

const searchLabels = (): string =>
    Object.values(props.productSearchFields ?? {})
        .filter(Boolean)
        .join(', ');

const extraFields = (
    product: PurchaseProductOption,
): Array<{ label: string; value: string }> =>
    Object.entries(product.search_fields ?? {})
        .filter(
            ([key, value]) =>
                !displayedFields.includes(key) &&
                value !== null &&
                value !== '',
        )
        .map(([key, value]) => ({
            label: props.productSearchFields[key] ?? key,
            value: String(value),
        }));

const round2 = (value: number): number => Math.round(value * 100) / 100;

const amount = (item: PurchaseCartItem): number =>
    round2(
        Math.max(
            0,
            Number(item.quantity || 0) * Number(item.unit_cost || 0) -
                Number(item.discount_amount || 0),
        ),
    );

const taxAmount = (item: PurchaseCartItem): number =>
    round2((amount(item) * Number(item.tax_rate || 0)) / 100);

const subtotal = computed(() =>
    round2(form.items.reduce((sum, item) => sum + amount(item), 0)),
);
const taxes = computed(() =>
    round2(form.items.reduce((sum, item) => sum + taxAmount(item), 0)),
);
const total = computed(() => round2(subtotal.value + taxes.value));
const money = (value: number): string => value.toFixed(2);

const csrfToken = (): string => {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie
        ? decodeURIComponent(cookie.split('=').slice(1).join('='))
        : '';
};

const runSearch = async (row: CartRow, open = false): Promise<void> => {
    const timer = searchTimers.get(row.uid);

    if (timer !== undefined) {
        window.clearTimeout(timer);
        searchTimers.delete(row.uid);
    }

    row.loading = true;

    if (open) {
        row.open = true;
    }

    searchError.value = '';

    try {
        const response = await fetch(
            searchProducts.url({ query: { q: row.search.trim() } }),
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) {
            throw new Error('No se pudieron buscar los productos.');
        }

        const payload = (await response.json()) as ProductSearchResponse;

        row.results = payload.products;
        row.active = Math.min(row.active, Math.max(row.results.length - 1, 0));
    } catch (error) {
        row.results = [];
        searchError.value =
            error instanceof Error
                ? error.message
                : 'No se pudieron buscar los productos.';
    } finally {
        row.loading = false;
    }
};

const queueSearch = (row: CartRow): void => {
    // Editing the term invalidates the previously chosen product.
    row.product_id = null;

    const current = searchTimers.get(row.uid);

    if (current !== undefined) {
        window.clearTimeout(current);
    }

    searchTimers.set(
        row.uid,
        window.setTimeout(() => {
            void runSearch(row);
        }, 200),
    );
};

const focusSearch = (row: CartRow): void => {
    row.open = true;

    if (row.results.length === 0 && !row.loading) {
        void runSearch(row);
    }
};

const moveActive = (row: CartRow, delta: number): void => {
    if (row.results.length === 0) {
        return;
    }

    row.active = (row.active + delta + row.results.length) % row.results.length;
};

const selectProduct = (row: CartRow, product: PurchaseProductOption): void => {
    row.product_id = product.id;
    row.unit_cost = Number(product.cost ?? 0);
    row.search = product.name + (product.sku ? ` (${product.sku})` : '');
    row.results = [product];
    row.active = 0;
    row.open = false;
    searchError.value = '';

    const index = form.items.indexOf(row);

    if (index !== -1) {
        delete form.errors[`items.${index}.product_id`];
    }
};

const selectActive = (row: CartRow): void => {
    const product = row.results[row.active];

    if (product) {
        selectProduct(row, product);
    }
};

const removeRow = (index: number): void => {
    const [removed] = form.items.splice(index, 1);

    if (removed) {
        const timer = searchTimers.get(removed.uid);

        if (timer !== undefined) {
            window.clearTimeout(timer);
        }

        searchTimers.delete(removed.uid);

        if (quickTarget.value === removed) {
            quickTarget.value = form.items[0] ?? null;
        }
    }

    form.clearErrors();
};

const openQuickCreate = (row?: CartRow): void => {
    const target = row ?? form.items[0] ?? newRow();

    if (!form.items.includes(target)) {
        form.items.push(target);
    }

    quickTarget.value = target;
    productForm.reset();
    productForm.name = target.product_id === null ? target.search.trim() : '';
    productForm.unit = 'pza';
    productForm.cost = 0;
    productForm.active = true;
    quickError.value = '';
    quickCreateOpen.value = true;
};

const submitQuickProduct = async (): Promise<void> => {
    if (!quickTarget.value) {
        return;
    }

    quickCreating.value = true;
    quickError.value = '';
    productForm.clearErrors();

    try {
        const response = await fetch(quick.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(productForm.data()),
        });

        if (response.status === 422) {
            const payload = (await response.json()) as {
                errors?: Record<string, string>;
            };

            Object.assign(productForm.errors, payload.errors ?? {});

            return;
        }

        if (!response.ok) {
            throw new Error('No se pudo crear el producto.');
        }

        const payload = (await response.json()) as {
            product: PurchaseProductOption;
        };
        const row = quickTarget.value;

        selectProduct(row, payload.product);
        quickCreateOpen.value = false;
        productForm.reset();
    } catch (error) {
        quickError.value =
            error instanceof Error
                ? error.message
                : 'No se pudo crear el producto.';
    } finally {
        quickCreating.value = false;
    }
};

const submit = (): void => {
    form.transform((data) => ({
        folio: data.folio,
        supplier_id: data.supplier_id,
        purchase_date: data.purchase_date,
        notes: data.notes,
        items: data.items.map((item) => ({
            product_id: item.product_id,
            quantity: Number(item.quantity),
            unit_cost: Number(item.unit_cost),
            discount_amount: Number(item.discount_amount || 0),
            tax_rate: Number(item.tax_rate),
        })),
    })).post(store.url());
};

onMounted(() => {
    form.items.forEach((row) => {
        void runSearch(row);
    });
});

onBeforeUnmount(() => {
    searchTimers.forEach((timer) => window.clearTimeout(timer));
});
</script>

<template>
    <Head title="Nueva compra" />

    <div class="flex max-w-5xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nueva compra"
            description="Captura la factura; el inventario de matriz se actualizará al guardar"
        />

        <div
            v-if="suppliers.length === 0"
            class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            Necesitas al menos un proveedor antes de registrar una compra.
            <Link :href="createSupplier()" class="underline underline-offset-4">
                Crear proveedor
            </Link>
        </div>

        <div class="flex justify-end">
            <Link :href="importXml()">
                <Button variant="outline" type="button"
                    >IMPORTAR FACTURA XML</Button
                >
            </Link>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <div
                class="grid gap-4 rounded-xl border bg-background p-5 md:grid-cols-3"
            >
                <div class="grid gap-2">
                    <Label for="folio">Folio de factura</Label>
                    <Input id="folio" v-model="form.folio" required />
                    <InputError :message="form.errors.folio" />
                </div>

                <div class="grid gap-2">
                    <Label for="supplier_id">Proveedor</Label>
                    <select
                        id="supplier_id"
                        v-model="form.supplier_id"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option :value="null" disabled>
                            Selecciona un proveedor
                        </option>
                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{ supplier.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.supplier_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="purchase_date">Fecha</Label>
                    <Input
                        id="purchase_date"
                        v-model="form.purchase_date"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.purchase_date" />
                </div>
            </div>

            <div class="rounded-xl border bg-background p-5">
                <div
                    class="mb-4 flex flex-wrap items-center justify-between gap-2"
                >
                    <h3 class="font-medium">Productos</h3>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="canCreateProduct"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openQuickCreate(form.items[0])"
                        >
                            <Plus class="mr-1 h-4 w-4" />
                            Nuevo producto
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="form.items.push(newRow())"
                        >
                            <Plus class="mr-1 h-4 w-4" />
                            Agregar producto
                        </Button>
                    </div>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="(item, index) in form.items"
                        :key="item.uid"
                        class="grid items-start gap-3 rounded-lg border p-3 md:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto]"
                    >
                        <div class="relative grid gap-2">
                            <Label :for="`product-${index}`">Producto</Label>
                            <Input
                                :id="`product-${index}`"
                                v-model="item.search"
                                autocomplete="off"
                                role="combobox"
                                :aria-expanded="item.open"
                                :placeholder="`Buscar por ${searchLabels()}`"
                                @input="queueSearch(item)"
                                @focus="focusSearch(item)"
                                @keydown.down.prevent="moveActive(item, 1)"
                                @keydown.up.prevent="moveActive(item, -1)"
                                @keydown.enter.prevent="selectActive(item)"
                                @keydown.esc="item.open = false"
                            />
                            <span
                                v-if="item.product_id"
                                class="text-xs text-muted-foreground"
                            >
                                Seleccionado: {{ item.search }}
                            </span>

                            <div
                                v-if="item.open"
                                class="absolute top-full left-0 z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-md border bg-popover shadow-lg"
                            >
                                <div
                                    v-if="item.loading"
                                    class="px-3 py-2 text-sm text-muted-foreground"
                                >
                                    Buscando...
                                </div>

                                <button
                                    v-for="(
                                        product, resultIndex
                                    ) in item.results"
                                    :key="product.id"
                                    type="button"
                                    class="flex w-full flex-col items-start gap-0.5 px-3 py-2 text-left text-sm hover:bg-accent"
                                    :class="
                                        resultIndex === item.active
                                            ? 'bg-accent'
                                            : ''
                                    "
                                    @mousedown.prevent
                                    @mouseenter="item.active = resultIndex"
                                    @click="selectProduct(item, product)"
                                >
                                    <span class="font-medium">
                                        {{ product.name }}
                                    </span>
                                    <span class="text-xs text-muted-foreground">
                                        <template v-if="product.sku">
                                            {{ product.sku }} ·
                                        </template>
                                        <template v-if="product.description">
                                            {{ product.description }} ·
                                        </template>
                                        {{ product.unit }} ·
                                        {{ money(Number(product.cost)) }} ·
                                        stock {{ product.stock }}
                                    </span>
                                    <span
                                        v-for="field in extraFields(product)"
                                        :key="field.label"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ field.label }}: {{ field.value }}
                                    </span>
                                </button>

                                <div
                                    v-if="
                                        !item.loading &&
                                        item.results.length === 0
                                    "
                                    class="px-3 py-2 text-sm text-muted-foreground"
                                >
                                    Sin resultados
                                </div>

                                <button
                                    v-if="canCreateProduct"
                                    type="button"
                                    class="flex w-full items-center gap-2 border-t px-3 py-2 text-left text-sm hover:bg-accent"
                                    @mousedown.prevent
                                    @click="openQuickCreate(item)"
                                >
                                    <Plus class="h-4 w-4" />
                                    Nuevo producto
                                    <span
                                        v-if="item.search.trim()"
                                        class="truncate text-muted-foreground"
                                    >
                                        “{{ item.search.trim() }}”
                                    </span>
                                </button>
                            </div>

                            <InputError
                                :message="
                                    form.errors[`items.${index}.product_id`]
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`quantity-${index}`">Cantidad</Label>
                            <Input
                                :id="`quantity-${index}`"
                                v-model.number="item.quantity"
                                type="number"
                                min="1"
                                required
                            />
                            <InputError
                                :message="
                                    form.errors[`items.${index}.quantity`]
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`cost-${index}`">Costo unitario</Label>
                            <Input
                                :id="`cost-${index}`"
                                v-model.number="item.unit_cost"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                            />
                            <InputError
                                :message="
                                    form.errors[`items.${index}.unit_cost`]
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`discount-${index}`">Descuento</Label>
                            <Input
                                :id="`discount-${index}`"
                                v-model.number="item.discount_amount"
                                type="number"
                                step="0.01"
                                min="0"
                            />
                            <InputError
                                :message="
                                    form.errors[
                                        `items.${index}.discount_amount`
                                    ]
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`tax-${index}`">Impuesto</Label>
                            <select
                                :id="`tax-${index}`"
                                v-model.number="item.tax_rate"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            >
                                <option
                                    v-for="rate in taxRates"
                                    :key="rate"
                                    :value="rate"
                                >
                                    {{ rate }}%
                                </option>
                            </select>
                            <InputError
                                :message="
                                    form.errors[`items.${index}.tax_rate`]
                                "
                            />
                        </div>

                        <div class="flex items-start gap-2 pt-8">
                            <span class="text-sm font-medium">
                                {{ money(amount(item)) }}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                title="Quitar producto"
                                :disabled="form.items.length === 1"
                                @click="removeRow(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </div>

                <p v-if="searchError" class="mt-3 text-sm text-destructive">
                    {{ searchError }}
                </p>
                <InputError :message="form.errors.items" />
            </div>

            <div
                class="grid gap-4 rounded-xl border bg-background p-5 md:grid-cols-2"
            >
                <div class="grid gap-2">
                    <Label for="notes">Observaciones</Label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <InputError :message="form.errors.notes" />
                </div>

                <div class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Subtotal</span>
                        <span>{{ money(subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Impuestos</span>
                        <span>{{ money(taxes) }}</span>
                    </div>
                    <div
                        class="flex justify-between border-t pt-2 text-base font-semibold"
                    >
                        <span>Total</span>
                        <span>{{ money(total) }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing">
                    Guardar factura
                </Button>
                <Link :href="purchasesIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </form>
    </div>

    <Dialog :open="quickCreateOpen" @update:open="quickCreateOpen = $event">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Nuevo producto</DialogTitle>
                <DialogDescription>
                    Se creará y seleccionará en la línea activa sin perder la
                    factura capturada.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submitQuickProduct">
                <div class="grid gap-2">
                    <Label for="quick-name">Nombre</Label>
                    <Input
                        id="quick-name"
                        v-model="productForm.name"
                        required
                    />
                    <InputError :message="productForm.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="quick-sku">SKU (opcional)</Label>
                    <Input id="quick-sku" v-model="productForm.sku" />
                    <InputError :message="productForm.errors.sku" />
                </div>

                <div class="grid gap-2">
                    <Label for="quick-barcode"
                        >Código de barras (opcional)</Label
                    >
                    <Input id="quick-barcode" v-model="productForm.barcode" />
                    <InputError :message="productForm.errors.barcode" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="quick-unit">Unidad</Label>
                        <Input
                            id="quick-unit"
                            v-model="productForm.unit"
                            required
                        />
                        <InputError :message="productForm.errors.unit" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="quick-cost">Costo de referencia</Label>
                        <Input
                            id="quick-cost"
                            v-model.number="productForm.cost"
                            type="number"
                            step="0.01"
                            min="0"
                        />
                        <InputError :message="productForm.errors.cost" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="quick-price">Precio de venta</Label>
                        <Input
                            id="quick-price"
                            v-model="productForm.price"
                            type="number"
                            step="0.01"
                            min="0"
                        />
                        <InputError :message="productForm.errors.price" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="quick-description"
                        >Descripción (opcional)</Label
                    >
                    <textarea
                        id="quick-description"
                        v-model="productForm.description"
                        rows="3"
                        class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <InputError :message="productForm.errors.description" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="productForm.active"
                        type="checkbox"
                        value="1"
                    />
                    Producto activo
                </label>

                <p v-if="quickError" class="text-sm text-destructive">
                    {{ quickError }}
                </p>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="quickCreateOpen = false"
                    >
                        Cancelar
                    </Button>
                    <Button type="submit" :disabled="quickCreating">
                        Crear y seleccionar
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
