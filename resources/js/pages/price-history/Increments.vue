<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index as priceHistoryIndex } from '@/routes/price-history';
import { exportMethod as priceHistoryExport } from '@/routes/price-history';
import { increments as priceHistoryIncrements } from '@/routes/price-history';

type Row = {
    product_id: number;
    product: string;
    sku: string | null;
    supplier: string;
    previous_cost: number;
    current_cost: number;
    increase_amount: number;
    increase_percent: number | null;
    purchase_date: string;
};

const props = defineProps<{
    rows: Row[];
    period: string;
    periods: Record<string, string>;
    sort: string;
    canExport: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Histórico de precios', href: priceHistoryIndex() },
            { title: 'Productos con incremento de costos' },
        ],
    },
});

const money = (value: number | null): string =>
    value === null ? '—' : Number(value).toFixed(2);

const changePeriod = (period: string): void => {
    router.get(priceHistoryIncrements().url, { period });
};

const changeSort = (sort: string): void => {
    router.get(priceHistoryIncrements().url, { period: props.period, sort });
};
</script>

<template>
    <Head title="Productos con incremento de costos" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Productos con incremento de costos"
                description="Comparación del primer y último costo válido del periodo"
            />
            <a
                v-if="canExport"
                :href="
                    priceHistoryExport('productos-incremento-costos', {
                        query: { period },
                    }).url
                "
            >
                <Button variant="outline">
                    <Download class="mr-1 h-4 w-4" /> Exportar Excel
                </Button>
            </a>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="(label, value) in periods"
                :key="value"
                type="button"
                size="sm"
                variant="ghost"
                :class="period === value ? 'bg-accent' : ''"
                @click="changePeriod(value)"
            >
                {{ label }}
            </Button>
        </div>

        <div class="flex gap-2">
            <Button
                type="button"
                size="sm"
                variant="ghost"
                @click="changeSort('percent')"
                >Mayor incremento %</Button
            >
            <Button
                type="button"
                size="sm"
                variant="ghost"
                @click="changeSort('amount')"
                >Mayor incremento monto</Button
            >
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Producto</th>
                        <th class="px-4 py-2 font-medium">SKU</th>
                        <th class="px-4 py-2 font-medium">Proveedor</th>
                        <th class="px-4 py-2 text-right font-medium">
                            Anterior
                        </th>
                        <th class="px-4 py-2 text-right font-medium">Actual</th>
                        <th class="px-4 py-2 text-right font-medium">
                            Incremento
                        </th>
                        <th class="px-4 py-2 text-right font-medium">%</th>
                        <th class="px-4 py-2 font-medium">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in rows"
                        :key="row.product_id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2">{{ row.product }}</td>
                        <td class="px-4 py-2">{{ row.sku ?? '—' }}</td>
                        <td class="px-4 py-2">{{ row.supplier }}</td>
                        <td class="px-4 py-2 text-right">
                            {{ money(row.previous_cost) }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ money(row.current_cost) }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ money(row.increase_amount) }}
                        </td>
                        <td class="px-4 py-2 text-right font-medium">
                            {{ row.increase_percent ?? '—' }}
                        </td>
                        <td class="px-4 py-2">{{ row.purchase_date }}</td>
                    </tr>
                    <tr v-if="rows.length === 0">
                        <td
                            colspan="8"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay productos con incremento en el periodo.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
