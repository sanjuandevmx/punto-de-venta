<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShoppingCart, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as salesIndex, store as storeSale } from '@/routes/sales';
import { search as searchSaleProducts } from '@/routes/sales/products';
import type {
    PurchaseProductOption,
    SaleCartItem,
    SaleStock,
    SerialOption,
} from '@/types';

type WarehouseOption = {
    id: number;
    name: string;
    code: string;
    type: string;
};
type SaleSearchResponse = {
    products: PurchaseProductOption[];
    fields: Record<string, string>;
};

const props = defineProps<{
    warehouses: WarehouseOption[];
    paymentMethods: Record<string, string>;
    productSearchFields: Record<string, string>;
    stocks: SaleStock[];
    serials: SerialOption[];
    suggestedFolio: string;
    mainWarehouseId: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Ventas', href: salesIndex() },
            { title: 'Punto de venta' },
        ],
    },
});

const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60_000)
    .toISOString()
    .slice(0, 10);

let nextUid = 1;

const form = useForm({
    folio: props.suggestedFolio,
    warehouse_id: props.mainWarehouseId,
    sale_date: today,
    payment_method: 'efectivo',
    discount_percent: 0,
    notes: '',
    items: [] as SaleCartItem[],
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

const toggleSerial = (item: SaleCartItem, serialNumber: string): void => {
    const index = item.serial_numbers.indexOf(serialNumber);

    if (index === -1) {
        item.serial_numbers.push(serialNumber);
    } else {
        item.serial_numbers.splice(index, 1);
    }
};

const clearSerialsOnWarehouseChange = (): void => {
    form.items.forEach((item) => {
        item.serial_numbers = [];
    });
};

const runSearch = async (): Promise<void> => {
    searchLoading.value = true;
    searchError.value = '';

    try {
        const response = await fetch(
            searchSaleProducts.url({ query: { q: query.value.trim() } }),
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) {
            throw new Error('No se pudieron buscar los productos.');
        }

        const payload = (await response.json()) as SaleSearchResponse;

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
            serial_numbers: [],
        });
    }

    query.value = '';
    results.value = [];
    searchOpen.value = false;
    delete form.errors.items;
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

const subtotal = computed(() =>
    round2(
        form.items.reduce(
            (sum, item) => sum + item.unit_price * Number(item.quantity || 0),
            0,
        ),
    ),
);

const discountAmount = computed(() =>
    round2((subtotal.value * Number(form.discount_percent || 0)) / 100),
);

const total = computed(() => round2(subtotal.value - discountAmount.value));

const hasInsufficientStock = computed(() =>
    form.items.some(
        (item) => Number(item.quantity || 0) > stockFor(item.product_id),
    ),
);

const requiredSerialsFor = (item: SaleCartItem): number =>
    Math.min(
        Number(item.quantity || 0),
        availableSerials(item.product_id).length,
    );

const serialsComplete = computed(() =>
    form.items.every(
        (item) => item.serial_numbers.length === requiredSerialsFor(item),
    ),
);

const warehouseName = computed(
    () =>
        props.warehouses.find((warehouse) => warehouse.id === form.warehouse_id)
            ?.name ?? '—',
);

const submit = (): void => {
    form.transform((data) => ({
        folio: data.folio,
        warehouse_id: data.warehouse_id,
        sale_date: data.sale_date,
        payment_method: data.payment_method,
        discount_percent: Number(data.discount_percent || 0),
        notes: data.notes,
        items: data.items.map((item) => ({
            product_id: item.product_id,
            quantity: Number(item.quantity),
            serial_numbers: item.serial_numbers,
        })),
    })).post(storeSale.url());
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
    <Head title="Punto de venta" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="flex flex-col space-y-6">
            <Heading
                variant="small"
                title="Punto de venta"
                description="Busca productos, arma el carrito y confirma la venta"
            />

            <form class="space-y-6" @submit.prevent="submit">
                <div
                    class="grid gap-4 rounded-xl border bg-background p-5 md:grid-cols-3"
                >
                    <div class="grid gap-2">
                        <Label for="folio">Folio</Label>
                        <Input id="folio" v-model="form.folio" required />
                        <InputError :message="form.errors.folio" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="warehouse_id">Almacén de la venta</Label>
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
                        <Label for="sale_date">Fecha</Label>
                        <Input
                            id="sale_date"
                            v-model="form.sale_date"
                            type="date"
                            required
                        />
                        <InputError :message="form.errors.sale_date" />
                    </div>
                </div>

                <div class="rounded-xl border bg-background p-5">
                    <h3 class="mb-4 font-medium">Buscar producto</h3>
                    <div class="relative">
                        <Input
                            id="product-search"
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
                                class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-accent"
                                :class="
                                    index === activeResult ? 'bg-accent' : ''
                                "
                                @mousedown.prevent
                                @mouseenter="activeResult = index"
                                @click="addToCart(product)"
                            >
                                <span class="flex flex-col">
                                    <span class="font-medium">
                                        {{ product.name }}
                                    </span>
                                    <span class="text-xs text-muted-foreground">
                                        <template v-if="product.sku">
                                            {{ product.sku }} ·
                                        </template>
                                        <template v-if="product.barcode">
                                            {{ product.barcode }} ·
                                        </template>
                                        {{ product.unit }} · existencia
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
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="flex items-center gap-2 font-medium">
                            <ShoppingCart class="h-4 w-4" />
                            Carrito
                        </h3>
                        <span class="text-sm text-muted-foreground">
                            {{ form.items.length }}
                            {{
                                form.items.length === 1
                                    ? 'artículo'
                                    : 'artículos'
                            }}
                        </span>
                    </div>

                    <div
                        v-if="form.items.length === 0"
                        class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
                    >
                        Busca un producto y agrégalo al carrito.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in form.items"
                            :key="item.uid"
                            class="grid items-center gap-3 rounded-lg border p-3 md:grid-cols-[minmax(0,2fr)_8rem_7rem_auto]"
                        >
                            <div>
                                <div class="font-medium">{{ item.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    <template v-if="item.sku">
                                        {{ item.sku }} ·
                                    </template>
                                    <template v-if="item.barcode">
                                        {{ item.barcode }} ·
                                    </template>
                                    {{ money(item.unit_price) }} /
                                    {{ item.unit }}
                                </div>
                            </div>

                            <div class="grid gap-1">
                                <Label :for="`sale-qty-${item.uid}`"
                                    >Cantidad</Label
                                >
                                <Input
                                    :id="`sale-qty-${item.uid}`"
                                    v-model.number="item.quantity"
                                    type="number"
                                    min="1"
                                />
                            </div>

                            <div class="text-right">
                                <div class="text-xs text-muted-foreground">
                                    Existencia {{ stockFor(item.product_id) }}
                                </div>
                                <div class="font-medium">
                                    {{ money(item.unit_price * item.quantity) }}
                                </div>
                            </div>

                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                title="Eliminar del carrito"
                                @click="removeItem(item.uid)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>

                            <div
                                v-if="
                                    availableSerials(item.product_id).length > 0
                                "
                                class="rounded-md border bg-muted/20 p-3 md:col-span-4"
                            >
                                <div class="mb-2 text-xs font-medium">
                                    Números de serie disponibles
                                    <span class="text-muted-foreground">
                                        ({{ item.serial_numbers.length }} /
                                        {{ requiredSerialsFor(item) }}
                                        requeridos)
                                    </span>
                                </div>
                                <div
                                    class="flex max-h-28 flex-wrap gap-2 overflow-y-auto"
                                >
                                    <label
                                        v-for="serial in availableSerials(
                                            item.product_id,
                                        )"
                                        :key="serial.id"
                                        class="flex items-center gap-1.5 rounded border bg-background px-2 py-1 text-xs"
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

                    <p
                        v-if="hasInsufficientStock"
                        class="mt-3 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        Alguna cantidad supera la existencia en
                        {{ warehouseName }}. La venta se registrará con stock
                        negativo, según la regla del sistema.
                    </p>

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
                        Confirmar venta
                    </Button>
                    <Link :href="salesIndex()">
                        <Button type="button" variant="ghost">
                            Ir al historial
                        </Button>
                    </Link>
                </div>
            </form>
        </div>

        <aside class="space-y-6">
            <div class="rounded-xl border bg-background p-5">
                <h3 class="mb-4 font-medium">Resumen</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Subtotal</span>
                        <span>{{ money(subtotal) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <Label for="discount_percent" class="whitespace-nowrap">
                            Descuento %
                        </Label>
                        <Input
                            id="discount_percent"
                            v-model.number="form.discount_percent"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            class="h-8 w-24"
                        />
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Descuento</span>
                        <span>-{{ money(discountAmount) }}</span>
                    </div>
                    <InputError :message="form.errors.discount_percent" />
                    <div
                        class="flex justify-between border-t pt-3 text-base font-semibold"
                    >
                        <span>Total</span>
                        <span>{{ money(total) }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-4 rounded-xl border bg-background p-5">
                <div class="grid gap-2">
                    <Label for="payment_method">Método de pago</Label>
                    <select
                        id="payment_method"
                        v-model="form.payment_method"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option
                            v-for="(label, method) in paymentMethods"
                            :key="method"
                            :value="method"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.payment_method" />
                </div>

                <div class="grid gap-2">
                    <Label for="sale-notes">Observaciones</Label>
                    <textarea
                        id="sale-notes"
                        v-model="form.notes"
                        rows="3"
                        class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <div
                class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
            >
                La venta descuenta existencias de
                <strong>{{ warehouseName }}</strong>. Si no hay suficiente
                stock, se permitirá stock negativo y quedará registrado en el
                historial.
            </div>
        </aside>
    </div>
</template>
