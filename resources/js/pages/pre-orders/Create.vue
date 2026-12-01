<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShoppingCart, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index as preOrdersIndex,
    store as storePreOrder,
} from '@/routes/pre-orders';
import { search as searchProducts } from '@/routes/pre-orders/products';
import type { PurchaseProductOption, SaleStock, SerialOption } from '@/types';

type WarehouseOption = { id: number; name: string; code: string; type: string };
type CartItem = {
    uid: number;
    product_id: number;
    name: string;
    sku: string | null;
    barcode: string | null;
    unit: string;
    unit_price: number;
    quantity: number;
    tax_rate: number;
    serial_numbers: string[];
};
type SearchResponse = {
    products: PurchaseProductOption[];
    fields: Record<string, string>;
};

const props = defineProps<{
    warehouses: WarehouseOption[];
    productSearchFields: Record<string, string>;
    stocks: SaleStock[];
    serials: SerialOption[];
    taxRates: number[];
    mainWarehouseId: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pre-órdenes', href: preOrdersIndex() },
            { title: 'Nueva pre-orden' },
        ],
    },
});

let nextUid = 1;

const form = useForm({
    warehouse_id: props.mainWarehouseId,
    notes: '',
    items: [] as CartItem[],
});

const query = ref('');
const results = ref<PurchaseProductOption[]>([]);
const searchOpen = ref(false);
const searchLoading = ref(false);
const searchError = ref('');
const activeResult = ref(0);
let searchTimer: number | undefined;

const searchLabels = Object.values(props.productSearchFields ?? {})
    .filter(Boolean)
    .join(', ');

const round2 = (value: number): number => Math.round(value * 100) / 100;
const money = (value: number): string => round2(value).toFixed(2);

const stockFor = (productId: number): number =>
    props.stocks.find(
        (stock) =>
            stock.product_id === productId &&
            stock.warehouse_id === form.warehouse_id,
    )?.quantity ?? 0;

const availableSerials = (productId: number): SerialOption[] =>
    props.serials.filter(
        (serial) =>
            serial.product_id === productId &&
            serial.warehouse_id === form.warehouse_id,
    );

const requiredSerialsFor = (item: CartItem): number =>
    Math.min(
        Number(item.quantity || 0),
        availableSerials(item.product_id).length,
    );

const toggleSerial = (item: CartItem, serialNumber: string): void => {
    const index = item.serial_numbers.indexOf(serialNumber);

    if (index === -1) {
        item.serial_numbers.push(serialNumber);
    } else {
        item.serial_numbers.splice(index, 1);
    }
};

const serialsComplete = computed(() =>
    form.items.every(
        (item) => item.serial_numbers.length === requiredSerialsFor(item),
    ),
);

const runSearch = async (): Promise<void> => {
    searchLoading.value = true;
    searchError.value = '';

    try {
        const response = await fetch(
            searchProducts.url({ query: { q: query.value.trim() } }),
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) {
            throw new Error('No se pudieron buscar los productos.');
        }

        const payload = (await response.json()) as SearchResponse;

        results.value = payload.products;
        activeResult.value = 0;
    } catch (error) {
        results.value = [];
        searchError.value =
            error instanceof Error
                ? error.message
                : 'No se pudieron buscar los productos.';
    } finally {
        searchLoading.value = false;
    }
};

const queueSearch = (): void => {
    if (searchTimer !== undefined) {
        window.clearTimeout(searchTimer);
    }

    searchTimer = window.setTimeout(() => {
        void runSearch();
    }, 200);
};

const focusSearch = (): void => {
    searchOpen.value = true;

    if (results.value.length === 0 && !searchLoading.value) {
        void runSearch();
    }
};

const moveActive = (delta: number): void => {
    if (results.value.length === 0) {
        return;
    }

    activeResult.value =
        (activeResult.value + delta + results.value.length) %
        results.value.length;
};

const addToCart = (product: PurchaseProductOption): void => {
    const existing = form.items.find((item) => item.product_id === product.id);

    if (existing) {
        existing.quantity += 1;
    } else {
        form.items.push({
            uid: nextUid++,
            product_id: product.id,
            name: product.name,
            sku: product.sku,
            barcode: product.barcode,
            unit: product.unit,
            unit_price: Number(product.price ?? 0),
            quantity: 1,
            tax_rate: 0,
            serial_numbers: [],
        });
    }

    query.value = '';
    results.value = [];
    searchOpen.value = false;
};

const selectActive = (): void => {
    const product = results.value[activeResult.value];

    if (product) {
        addToCart(product);
    }
};

const removeItem = (uid: number): void => {
    const index = form.items.findIndex((item) => item.uid === uid);

    if (index !== -1) {
        form.items.splice(index, 1);
    }
};

const clearSerialsOnWarehouseChange = (): void => {
    form.items.forEach((item) => {
        item.serial_numbers = [];
    });
};

const subtotal = computed(() =>
    round2(
        form.items.reduce(
            (sum, item) => sum + item.unit_price * Number(item.quantity || 0),
            0,
        ),
    ),
);

const taxes = computed(() =>
    round2(
        form.items.reduce(
            (sum, item) =>
                sum +
                (item.unit_price *
                    Number(item.quantity || 0) *
                    Number(item.tax_rate || 0)) /
                    100,
            0,
        ),
    ),
);

const total = computed(() => round2(subtotal.value + taxes.value));

const warehouseName = computed(
    () =>
        props.warehouses.find((warehouse) => warehouse.id === form.warehouse_id)
            ?.name ?? '—',
);

const submit = (): void => {
    form.transform((data) => ({
        warehouse_id: data.warehouse_id,
        notes: data.notes,
        items: data.items.map((item) => ({
            product_id: item.product_id,
            quantity: Number(item.quantity),
            tax_rate: Number(item.tax_rate || 0),
            serial_numbers: item.serial_numbers,
        })),
    })).post(storePreOrder.url());
};

onMounted(() => {
    void runSearch();
});

onBeforeUnmount(() => {
    if (searchTimer !== undefined) {
        window.clearTimeout(searchTimer);
    }
});
</script>

<template>
    <Head title="Nueva pre-orden" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="flex flex-col space-y-6">
            <Heading
                variant="small"
                title="Nueva pre-orden"
                description="Captura el pedido; el inventario se descontará al formalizar la venta"
            />

            <form class="space-y-6" @submit.prevent="submit">
                <div
                    class="grid gap-4 rounded-xl border bg-background p-5 md:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <Label for="warehouse_id">Almacén / sucursal</Label>
                        <select
                            id="warehouse_id"
                            v-model.number="form.warehouse_id"
                            required
                            class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            @change="clearSerialsOnWarehouseChange"
                        >
                            <option
                                v-for="warehouse in warehouses"
                                :key="warehouse.id"
                                :value="warehouse.id"
                            >
                                {{ warehouse.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.warehouse_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="notes">Observaciones</Label>
                        <Input id="notes" v-model="form.notes" />
                        <InputError :message="form.errors.notes" />
                    </div>
                </div>

                <div class="rounded-xl border bg-background p-5">
                    <h3 class="mb-4 font-medium">Buscar producto</h3>
                    <div class="relative">
                        <Input
                            id="preorder-search"
                            v-model="query"
                            autocomplete="off"
                            role="combobox"
                            :aria-expanded="searchOpen"
                            :placeholder="`Buscar por ${searchLabels}`"
                            @input="queueSearch"
                            @focus="focusSearch"
                            @keydown.down.prevent="moveActive(1)"
                            @keydown.up.prevent="moveActive(-1)"
                            @keydown.enter.prevent="selectActive"
                            @keydown.esc="searchOpen = false"
                        />
                        <div
                            v-if="searchOpen"
                            class="absolute top-full left-0 z-20 mt-1 max-h-80 w-full overflow-y-auto rounded-md border bg-popover shadow-lg"
                        >
                            <div
                                v-if="searchLoading"
                                class="px-3 py-2 text-sm text-muted-foreground"
                            >
                                Buscando...
                            </div>
                            <button
                                v-for="(product, index) in results"
                                :key="product.id"
                                type="button"
                                class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-accent"
                                :class="
                                    index === activeResult ? 'bg-accent' : ''
                                "
                                @mousedown.prevent
                                @mouseenter="activeResult = index"
                                @click="addToCart(product)"
                            >
                                <span>
                                    <span class="font-medium">{{
                                        product.name
                                    }}</span>
                                    <span
                                        class="block text-xs text-muted-foreground"
                                    >
                                        {{ product.sku }}
                                        {{ product.barcode }} · existencia
                                        {{ stockFor(product.id) }}
                                    </span>
                                </span>
                                <span class="font-medium">
                                    {{ money(Number(product.price ?? 0)) }}
                                </span>
                            </button>
                            <div
                                v-if="!searchLoading && results.length === 0"
                                class="px-3 py-2 text-sm text-muted-foreground"
                            >
                                Sin resultados
                            </div>
                        </div>
                    </div>
                    <p v-if="searchError" class="mt-2 text-sm text-destructive">
                        {{ searchError }}
                    </p>
                </div>

                <div class="rounded-xl border bg-background p-5">
                    <h3 class="mb-4 flex items-center gap-2 font-medium">
                        <ShoppingCart class="h-4 w-4" />
                        Pedido
                    </h3>
                    <div
                        v-if="form.items.length === 0"
                        class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
                    >
                        Agrega productos para generar la pre-orden.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="item in form.items"
                            :key="item.uid"
                            class="grid gap-3 rounded-lg border p-3 md:grid-cols-[minmax(0,2fr)_7rem_7rem_6rem_auto]"
                        >
                            <div>
                                <div class="font-medium">{{ item.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ item.sku }} ·
                                    {{ money(item.unit_price) }}
                                </div>
                            </div>
                            <div class="grid gap-1">
                                <Label :for="`qty-${item.uid}`">Cant.</Label>
                                <Input
                                    :id="`qty-${item.uid}`"
                                    v-model.number="item.quantity"
                                    type="number"
                                    min="1"
                                />
                            </div>
                            <div class="grid gap-1">
                                <Label :for="`tax-${item.uid}`"
                                    >Impuesto %</Label
                                >
                                <select
                                    :id="`tax-${item.uid}`"
                                    v-model.number="item.tax_rate"
                                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                                >
                                    <option
                                        v-for="rate in taxRates"
                                        :key="rate"
                                        :value="rate"
                                    >
                                        {{ rate }}%
                                    </option>
                                </select>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-muted-foreground">
                                    {{ stockFor(item.product_id) }} disp.
                                </div>
                                <div class="font-medium">
                                    {{ money(item.unit_price * item.quantity) }}
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removeItem(item.uid)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                            <div
                                v-if="
                                    availableSerials(item.product_id).length > 0
                                "
                                class="rounded-md border bg-muted/20 p-2 md:col-span-5"
                            >
                                <div class="mb-1 text-xs">
                                    Series ({{ item.serial_numbers.length }} /
                                    {{ requiredSerialsFor(item) }} requeridos)
                                </div>
                                <div
                                    class="flex max-h-24 flex-wrap gap-2 overflow-y-auto"
                                >
                                    <label
                                        v-for="serial in availableSerials(
                                            item.product_id,
                                        )"
                                        :key="serial.id"
                                        class="flex items-center gap-1 rounded border bg-background px-2 py-1 text-xs"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                item.serial_numbers.includes(
                                                    serial.serial_number,
                                                )
                                            "
                                            @change="
                                                toggleSerial(
                                                    item,
                                                    serial.serial_number,
                                                )
                                            "
                                        />
                                        {{ serial.serial_number }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <InputError :message="form.errors.items" />
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        type="submit"
                        :disabled="
                            form.processing ||
                            form.items.length === 0 ||
                            !serialsComplete
                        "
                    >
                        GENERAR PRE-ORDEN
                    </Button>
                    <Link :href="preOrdersIndex()">
                        <Button type="button" variant="ghost">Cancelar</Button>
                    </Link>
                </div>
            </form>
        </div>

        <aside class="space-y-4">
            <div class="rounded-xl border bg-background p-5">
                <h3 class="mb-4 font-medium">Resumen</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Subtotal</span>
                        <span>{{ money(subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Impuestos</span>
                        <span>{{ money(taxes) }}</span>
                    </div>
                    <div
                        class="flex justify-between border-t pt-3 text-base font-semibold"
                    >
                        <span>Total</span>
                        <span>{{ money(total) }}</span>
                    </div>
                </div>
            </div>
            <div
                class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
            >
                El inventario de <strong>{{ warehouseName }}</strong> no se
                modifica aquí. Se descontará al formalizar la venta.
            </div>
        </aside>
    </div>
</template>
