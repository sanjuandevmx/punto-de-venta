<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, Search } from '@lucide/vue';
import { ref } from 'vue';
import PriceEvolutionChart from '@/components/PriceEvolutionChart.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ticket as purchaseTicket } from '@/routes/purchases';
import { index as priceHistoryIndex } from '@/routes/price-history';
import { exportMethod as priceHistoryExport } from '@/routes/price-history';
import { increments as priceHistoryIncrements } from '@/routes/price-history';
import { alertSettings } from '@/routes/price-history';
import { acknowledge as acknowledgeAlert } from '@/routes/price-history/alerts';
import type {
    PriceAlert,
    PriceHistoryRow,
    PriceIndicators,
    ProviderComparison,
} from '@/types';

type ProductOption = {
    id: number;
    name: string;
    sku: string | null;
    barcode: string | null;
    unit: string;
};

const props = defineProps<{
    products: {
        data: ProductOption[];
        current_page: number;
        last_page: number;
    };
    selected: {
        id: number;
        name: string;
        sku: string | null;
        barcode: string | null;
        unit: string;
    } | null;
    filters: Record<string, string | null>;
    periods: Record<string, string>;
    suppliers: { id: number; name: string }[];
    indicators: PriceIndicators;
    provider_comparison: ProviderComparison[];
    chart: PriceHistoryRow[];
    history: {
        data: PriceHistoryRow[];
        current_page: number;
        last_page: number;
    };
    alerts: PriceAlert[];
    alert_threshold: string;
    canConfigure: boolean;
    canExport: boolean;
    conversion_warning: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Histórico de precios', href: priceHistoryIndex() },
        ],
    },
});

const filters = useForm({
    search: props.filters.search ?? '',
    product_id: props.filters.product_id ?? '',
    period: props.filters.period ?? '12m',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    supplier_id: props.filters.supplier_id ?? '',
    provider_mode: props.filters.provider_mode ?? 'all',
    sort: props.filters.sort ?? 'date',
    direction: props.filters.direction ?? 'desc',
});

const chartMode = ref<'net' | 'gross'>('net');
const chartForm = useForm({ increase_alert_percent: props.alert_threshold });

const money = (value: number | string | null): string =>
    value === null ? '—' : Number(value).toFixed(2);

const applyFilters = (): void => {
    filters.get(priceHistoryIndex().url, {
        preserveState: true,
        replace: true,
    });
};

const selectProduct = (id: number): void => {
    filters.product_id = id;
    applyFilters();
};

const searchPage = (page: number): void => {
    router.get(
        priceHistoryIndex().url,
        { ...filters.data(), products_page: page },
        { preserveState: true },
    );
};

const historyPage = (page: number): void => {
    router.get(
        priceHistoryIndex().url,
        { ...filters.data(), history_page: page },
        { preserveState: true },
    );
};

const exportUrl = (type: string): string =>
    priceHistoryExport(type, {
        query: {
            product_id: filters.product_id,
            period: filters.period,
            from: filters.from,
            to: filters.to,
            supplier_id: filters.supplier_id,
        },
    }).url;

const saveThreshold = (): void => {
    chartForm.patch(alertSettings().url);
};
</script>

<template>
    <Head title="Histórico de precios" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <Heading
                variant="small"
                title="HISTÓRICO DE PRECIOS"
                description="Evolución de costos de adquisición por producto y proveedor"
            />
            <Link :href="priceHistoryIncrements()">
                <Button variant="outline"
                    >Productos con incremento de costos</Button
                >
            </Link>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-background p-4 md:grid-cols-[1.2fr_1fr_1fr_1fr_auto]"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <Label for="search">Producto / SKU / código de barras</Label>
                <Input
                    id="search"
                    v-model="filters.search"
                    placeholder="Buscar producto"
                />
            </div>
            <div class="grid gap-2">
                <Label for="period">Periodo</Label>
                <select
                    id="period"
                    v-model="filters.period"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                >
                    <option
                        v-for="(label, value) in periods"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="from">Desde</Label>
                <Input
                    id="from"
                    v-model="filters.from"
                    type="date"
                    :disabled="filters.period !== 'custom'"
                />
            </div>
            <div class="grid gap-2">
                <Label for="to">Hasta</Label>
                <Input
                    id="to"
                    v-model="filters.to"
                    type="date"
                    :disabled="filters.period !== 'custom'"
                />
            </div>
            <div class="flex items-end">
                <Button type="submit" size="sm">
                    <Search class="mr-1 h-4 w-4" />
                    Buscar
                </Button>
            </div>
        </form>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="grid gap-4 rounded-xl border bg-background p-4">
                <h3 class="font-medium">Productos</h3>
                <div class="max-h-64 space-y-1 overflow-y-auto">
                    <button
                        v-for="product in products.data"
                        :key="product.id"
                        type="button"
                        class="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-accent"
                        :class="
                            filters.product_id == product.id ? 'bg-accent' : ''
                        "
                        @click="selectProduct(product.id)"
                    >
                        <span class="font-medium">{{ product.name }}</span>
                        <span class="block text-xs text-muted-foreground">
                            {{ product.sku }} · {{ product.barcode }} ·
                            {{ product.unit }}
                        </span>
                    </button>
                </div>
                <div class="flex justify-between text-xs text-muted-foreground">
                    <span
                        >Página {{ products.current_page }} de
                        {{ products.last_page }}</span
                    >
                    <span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="products.current_page <= 1"
                            @click="searchPage(products.current_page - 1)"
                        >
                            Ant.
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="
                                products.current_page >= products.last_page
                            "
                            @click="searchPage(products.current_page + 1)"
                        >
                            Sig.
                        </Button>
                    </span>
                </div>
            </div>

            <div class="grid gap-4 rounded-xl border bg-background p-4">
                <h3 class="font-medium">Filtros de proveedor</h3>
                <div class="grid gap-2">
                    <Label for="provider_mode">Proveedores</Label>
                    <select
                        id="provider_mode"
                        v-model="filters.provider_mode"
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                    >
                        <option value="all">Todos los proveedores</option>
                        <option value="single">Un proveedor</option>
                    </select>
                </div>
                <div
                    v-if="filters.provider_mode === 'single'"
                    class="grid gap-2"
                >
                    <Label for="supplier_id">Proveedor</Label>
                    <select
                        id="supplier_id"
                        v-model="filters.supplier_id"
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{ supplier.name }}
                        </option>
                    </select>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="applyFilters"
                >
                    Aplicar proveedor
                </Button>
            </div>
        </div>

        <section v-if="selected" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-lg font-medium">{{ selected.name }}</h3>
                <div v-if="canExport" class="flex flex-wrap gap-2">
                    <a :href="exportUrl('historico-precios-producto')">
                        <Button variant="outline" size="sm">
                            <Download class="mr-1 h-4 w-4" /> Producto
                        </Button>
                    </a>
                    <a :href="exportUrl('comparacion-proveedores')">
                        <Button variant="outline" size="sm">Proveedores</Button>
                    </a>
                    <a :href="exportUrl('productos-incremento-costos')">
                        <Button variant="outline" size="sm">Incrementos</Button>
                    </a>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">Último neto</div>
                    <div class="text-xl font-semibold">
                        {{ money(indicators.last_net_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">
                        Último con impuestos
                    </div>
                    <div class="text-xl font-semibold">
                        {{ money(indicators.last_gross_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">Promedio neto</div>
                    <div class="text-xl font-semibold">
                        {{ money(indicators.average_net_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">
                        Promedio con impuestos
                    </div>
                    <div class="text-xl font-semibold">
                        {{ money(indicators.average_gross_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">
                        Mínimo neto / máximo neto
                    </div>
                    <div class="font-semibold">
                        {{ money(indicators.minimum_net_unit_cost) }} /
                        {{ money(indicators.maximum_net_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">
                        Mínimo / máximo con impuestos
                    </div>
                    <div class="font-semibold">
                        {{ money(indicators.minimum_gross_unit_cost) }} /
                        {{ money(indicators.maximum_gross_unit_cost) }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">Última compra</div>
                    <div class="font-semibold">
                        {{ indicators.last_purchase_date ?? '—' }}
                    </div>
                    <div class="text-muted-foreground">
                        {{ indicators.last_supplier ?? '—' }}
                    </div>
                </div>
                <div class="rounded-xl border bg-background p-4 text-sm">
                    <div class="text-muted-foreground">
                        Variación vs. compra anterior
                    </div>
                    <div class="text-xl font-semibold">
                        {{
                            indicators.variation_percent === null
                                ? '—'
                                : `${indicators.variation_percent}%`
                        }}
                    </div>
                </div>
            </div>

            <div class="rounded-xl border bg-background p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-medium">Evolución de precios</h3>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :class="chartMode === 'net' ? 'bg-accent' : ''"
                            @click="chartMode = 'net'"
                        >
                            Antes de impuestos
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :class="chartMode === 'gross' ? 'bg-accent' : ''"
                            @click="chartMode = 'gross'"
                        >
                            Con impuestos
                        </Button>
                    </div>
                </div>
                <PriceEvolutionChart :points="chart" :mode="chartMode" />
            </div>

            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">
                    Comparación entre proveedores
                </h3>
                <div
                    v-if="conversion_warning"
                    class="border-b bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    Algunos registros no tienen conversión de unidad comparable;
                    no se comparan directamente como si fueran idénticos.
                </div>
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-2 font-medium">Proveedor</th>
                            <th class="px-4 py-2 font-medium">Última fecha</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Último neto
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Último con impuestos
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Promedio
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Compras
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Variación %
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in provider_comparison"
                            :key="row.supplier_id"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ row.supplier }}</td>
                            <td class="px-4 py-2">
                                {{ row.last_purchase_date }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.last_net_unit_cost) }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.last_gross_unit_cost) }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.average_net_unit_cost) }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ row.count }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{
                                    row.variation_percent === null
                                        ? '—'
                                        : row.variation_percent
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="space-y-3 rounded-xl border bg-background p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-medium">Historial de compras</h3>
                    <div class="flex gap-2">
                        <select
                            v-model="filters.sort"
                            class="h-8 rounded-md border border-input bg-background px-2 text-xs"
                            @change="applyFilters"
                        >
                            <option value="date">Fecha</option>
                            <option value="cost">Costo</option>
                        </select>
                        <select
                            v-model="filters.direction"
                            class="h-8 rounded-md border border-input bg-background px-2 text-xs"
                            @change="applyFilters"
                        >
                            <option value="desc">Desc.</option>
                            <option value="asc">Asc.</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead
                            class="border-b bg-muted/40 text-left text-muted-foreground"
                        >
                            <tr>
                                <th class="px-3 py-2 font-medium">Fecha</th>
                                <th class="px-3 py-2 font-medium">Folio</th>
                                <th class="px-3 py-2 font-medium">Proveedor</th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Cant.
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Original
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Descuento
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Neto
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Impuestos
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    Con impuestos
                                </th>
                                <th class="px-3 py-2 font-medium">Factura</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in history.data"
                                :key="row.id"
                                class="border-b last:border-0"
                            >
                                <td class="px-3 py-2">
                                    {{ row.purchase_date }}
                                </td>
                                <td class="px-3 py-2">
                                    {{ row.invoice_number }}
                                </td>
                                <td class="px-3 py-2">{{ row.supplier }}</td>
                                <td class="px-3 py-2 text-right">
                                    {{ row.quantity }} {{ row.unit_of_measure }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ money(row.original_unit_price) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ money(row.discount_amount) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ money(row.net_unit_cost) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ money(row.tax_amount) }}
                                </td>
                                <td class="px-3 py-2 text-right font-medium">
                                    {{ money(row.gross_unit_cost) }}
                                </td>
                                <td class="px-3 py-2">
                                    <a
                                        :href="
                                            purchaseTicket(row.purchase_id).url
                                        "
                                        target="_blank"
                                        class="underline"
                                    >
                                        Ver
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="history.data.length === 0">
                                <td
                                    colspan="10"
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    No hay registros históricos para este
                                    producto/filtro.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    class="flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span
                        >Página {{ history.current_page }} de
                        {{ history.last_page }}</span
                    >
                    <span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="history.current_page <= 1"
                            @click="historyPage(history.current_page - 1)"
                            >Ant.</Button
                        >
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="
                                history.current_page >= history.last_page
                            "
                            @click="historyPage(history.current_page + 1)"
                            >Sig.</Button
                        >
                    </span>
                </div>
            </section>

            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">
                    Alertas de incremento
                </h3>
                <table class="w-full text-sm">
                    <tbody>
                        <tr
                            v-for="alert in alerts"
                            :key="alert.id"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ alert.product }}</td>
                            <td class="px-4 py-2">{{ alert.supplier }}</td>
                            <td class="px-4 py-2 text-right">
                                {{ money(alert.previous_cost) }} →
                                {{ money(alert.new_cost) }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ alert.variation_percent }}%
                            </td>
                            <td class="px-4 py-2">{{ alert.purchase_date }}</td>
                            <td class="px-4 py-2 text-right">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="
                                        router.post(
                                            acknowledgeAlert(alert.id).url,
                                        )
                                    "
                                >
                                    Marcar leída
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="alerts.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                No hay alertas.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <form
                v-if="canConfigure"
                class="flex items-end gap-3 rounded-xl border bg-background p-4"
                @submit.prevent="saveThreshold"
            >
                <div class="grid gap-2">
                    <Label for="threshold"
                        >Umbral de alerta de incremento (%)</Label
                    >
                    <Input
                        id="threshold"
                        v-model.number="chartForm.increase_alert_percent"
                        type="number"
                        step="0.01"
                        min="0"
                    />
                </div>
                <Button type="submit" variant="outline">Guardar umbral</Button>
            </form>
        </section>
    </div>
</template>
