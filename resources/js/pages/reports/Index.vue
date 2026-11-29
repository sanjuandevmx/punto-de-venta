<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as reportsIndex, print as reportsPrint } from '@/routes/reports';
import type {
    ReportFilters,
    ReportRankingRow,
    ReportReturn,
    ReportSale,
    ReportSummary,
} from '@/types';

type Option = { id: number; name: string };

const props = defineProps<{
    filters: ReportFilters;
    summary: ReportSummary;
    top_products: ReportRankingRow[];
    by_user: ReportRankingRow[];
    by_warehouse: ReportRankingRow[];
    by_payment_method: ReportRankingRow[];
    sales: ReportSale[];
    returns: ReportReturn[];
    periods: Record<string, string>;
    warehouses: Option[];
    users: Option[];
    paymentMethods: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Reportes', href: reportsIndex() }],
    },
});

const filters = useForm({
    period: props.filters.period,
    from: props.filters.from,
    to: props.filters.to,
    warehouse_id: props.filters.warehouse_id ?? '',
    user_id: props.filters.user_id ?? '',
});

const applyFilters = (): void => {
    filters.get(reportsIndex().url, {
        preserveState: true,
        replace: true,
    });
};

const money = (value: number | string): string => Number(value).toFixed(2);

const printUrl = (): string =>
    reportsPrint.url({
        query: {
            period: filters.period,
            from: filters.from,
            to: filters.to,
            warehouse_id: filters.warehouse_id,
            user_id: filters.user_id,
        },
    });
</script>

<template>
    <Head title="Reportes de ventas" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Reportes de ventas"
                :description="`Del ${filters.from} al ${filters.to}`"
            />
            <Link :href="printUrl()">
                <Button variant="outline">
                    <Printer class="mr-2 h-4 w-4" />
                    Imprimir reporte
                </Button>
            </Link>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-background p-4 md:grid-cols-5"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <Label for="period">Periodo</Label>
                <select
                    id="period"
                    v-model="filters.period"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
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
                <Input id="from" v-model="filters.from" type="date" />
            </div>
            <div class="grid gap-2">
                <Label for="to">Hasta</Label>
                <Input id="to" v-model="filters.to" type="date" />
            </div>
            <div class="grid gap-2">
                <Label for="warehouse">Sucursal</Label>
                <select
                    id="warehouse"
                    v-model="filters.warehouse_id"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option value="">Todas</option>
                    <option
                        v-for="warehouse in warehouses"
                        :key="warehouse.id"
                        :value="warehouse.id"
                    >
                        {{ warehouse.name }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="user">Usuario</Label>
                <select
                    id="user"
                    v-model="filters.user_id"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option value="">Todos</option>
                    <option
                        v-for="user in users"
                        :key="user.id"
                        :value="user.id"
                    >
                        {{ user.name }}
                    </option>
                </select>
            </div>
            <div class="md:col-span-5">
                <Button type="submit" size="sm">Generar reporte</Button>
            </div>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">
                    Número de ventas
                </div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ summary.sales_count }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">Total vendido</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ money(summary.total_sold) }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">
                    Productos vendidos
                </div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ summary.products_sold }}
                    <span class="text-sm font-normal text-muted-foreground">
                        ({{ summary.distinct_products }} distintos)
                    </span>
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">
                    Descuentos aplicados
                </div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ money(summary.discounts) }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">Cancelaciones</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ summary.cancellations_count }}
                    <span class="text-sm font-normal text-muted-foreground">
                        ({{ money(summary.cancellations_total) }})
                    </span>
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">Devoluciones</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ summary.returns_count }}
                    <span class="text-sm font-normal text-muted-foreground">
                        ({{ money(summary.returns_total) }})
                    </span>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">
                    Productos más vendidos
                </h3>
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-2 font-medium">Producto</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Cant.
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Importe
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in top_products"
                            :key="row.product_id ?? row.product"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ row.product }}</td>
                            <td class="px-4 py-2 text-right">
                                {{ row.quantity }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.amount ?? 0) }}
                            </td>
                        </tr>
                        <tr v-if="top_products.length === 0">
                            <td
                                colspan="3"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Sin datos en el periodo.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">
                    Ventas por usuario
                </h3>
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-2 font-medium">Usuario</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Ventas
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in by_user"
                            :key="row.name"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ row.name }}</td>
                            <td class="px-4 py-2 text-right">
                                {{ row.count }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">
                    Ventas por sucursal
                </h3>
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-2 font-medium">Almacén</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Ventas
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in by_warehouse"
                            :key="row.name"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ row.name }}</td>
                            <td class="px-4 py-2 text-right">
                                {{ row.count }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="overflow-x-auto rounded-xl border bg-background">
                <h3 class="border-b px-4 py-3 font-medium">Métodos de pago</h3>
                <table class="w-full text-sm">
                    <thead
                        class="border-b bg-muted/40 text-left text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-2 font-medium">Método</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Ventas
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in by_payment_method"
                            :key="row.method"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">{{ row.label }}</td>
                            <td class="px-4 py-2 text-right">
                                {{ row.count }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{ money(row.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">Detalle de ventas</h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Folio</th>
                        <th class="px-4 py-2 font-medium">Fecha</th>
                        <th class="px-4 py-2 font-medium">Almacén</th>
                        <th class="px-4 py-2 font-medium">Usuario</th>
                        <th class="px-4 py-2 font-medium">Pago</th>
                        <th class="px-4 py-2 font-medium">Estado</th>
                        <th class="px-4 py-2 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sale in sales"
                        :key="sale.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2">{{ sale.folio }}</td>
                        <td class="px-4 py-2">{{ sale.sale_date }}</td>
                        <td class="px-4 py-2">{{ sale.warehouse }}</td>
                        <td class="px-4 py-2">{{ sale.user }}</td>
                        <td class="px-4 py-2">{{ sale.payment_method }}</td>
                        <td class="px-4 py-2">{{ sale.status }}</td>
                        <td class="px-4 py-2 text-right">
                            {{ money(sale.total) }}
                        </td>
                    </tr>
                    <tr v-if="sales.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay ventas en el periodo seleccionado.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
