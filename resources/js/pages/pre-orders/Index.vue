<script setup lang="ts">
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { Plus, Search } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    create as createPreOrder,
    find as findPreOrder,
    index as preOrdersIndex,
    process as processPreOrder,
    show as showPreOrder,
} from '@/routes/pre-orders';
import type { PreOrderSummary } from '@/types';

const props = defineProps<{
    orders: PreOrderSummary[];
    filters: { folio: string; status: string; from: string; to: string };
    statuses: string[];
    canProcess: boolean;
    canCreate: boolean;
    canCancel: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pre-órdenes', href: preOrdersIndex() }],
    },
});

usePoll(15000, { only: ['orders'] });

const filters = useForm({ ...props.filters });
const folio = ref('');

const applyFilters = (): void => {
    filters.get(preOrdersIndex().url, {
        preserveState: true,
        replace: true,
    });
};

const searchFolio = (): void => {
    if (folio.value.trim() === '') {
        return;
    }

    router.get(findPreOrder({ query: { folio: folio.value.trim() } }).url);
};

const statusLabel = (status: string): string =>
    ({
        PENDIENTE: 'Pendiente',
        EN_PROCESO: 'En proceso',
        COMPLETADA: 'Completada',
        CANCELADA: 'Cancelada',
        VENCIDA: 'Vencida',
    })[status] ?? status;
</script>

<template>
    <Head title="Pre-órdenes" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Pre-órdenes"
                description="Pedidos capturados por cajeros, pendientes de formalización"
            />
            <Link v-if="canCreate" :href="createPreOrder()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nueva Pre-Orden
                </Button>
            </Link>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-background p-4 md:grid-cols-[1fr_1fr_1fr_1fr_auto]"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <Label for="filter-folio">Folio</Label>
                <Input id="filter-folio" v-model="filters.folio" />
            </div>
            <div class="grid gap-2">
                <Label for="filter-status">Estado</Label>
                <select
                    id="filter-status"
                    v-model="filters.status"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                >
                    <option value="">Todos</option>
                    <option
                        v-for="status in statuses"
                        :key="status"
                        :value="status"
                    >
                        {{ statusLabel(status) }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="filter-from">Desde</Label>
                <Input id="filter-from" v-model="filters.from" type="date" />
            </div>
            <div class="grid gap-2">
                <Label for="filter-to">Hasta</Label>
                <Input id="filter-to" v-model="filters.to" type="date" />
            </div>
            <div class="flex items-end">
                <Button type="submit" size="sm">Filtrar</Button>
            </div>
        </form>

        <form
            class="flex items-end gap-2 rounded-xl border bg-background p-4"
            @submit.prevent="searchFolio"
        >
            <div class="grid flex-1 gap-2">
                <Label for="quick-folio">Buscar un folio específico</Label>
                <Input
                    id="quick-folio"
                    v-model="folio"
                    placeholder="PO-20261130-ABC123"
                />
            </div>
            <Button type="submit" variant="outline" size="sm">
                <Search class="mr-1 h-4 w-4" />
                Recuperar
            </Button>
        </form>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Folio</th>
                        <th class="px-4 py-3 font-medium">Fecha y hora</th>
                        <th class="px-4 py-3 font-medium">Cajero</th>
                        <th class="px-4 py-3 font-medium">Productos</th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 text-right font-medium">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="order in orders"
                        :key="order.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">{{ order.folio }}</td>
                        <td class="px-4 py-3">
                            {{ new Date(order.created_at).toLocaleString() }}
                        </td>
                        <td class="px-4 py-3">{{ order.cashier }}</td>
                        <td class="px-4 py-3">{{ order.items_count }}</td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ Number(order.total).toFixed(2) }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="
                                    order.status === 'COMPLETADA'
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : order.status === 'PENDIENTE'
                                          ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'
                                          : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ statusLabel(order.status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-1">
                                <Link :href="showPreOrder(order.id).url">
                                    <Button variant="ghost" size="sm"
                                        >Ver</Button
                                    >
                                </Link>
                                <Link
                                    v-if="
                                        canProcess &&
                                        ['PENDIENTE', 'EN_PROCESO'].includes(
                                            order.status,
                                        )
                                    "
                                    :href="processPreOrder(order.id).url"
                                >
                                    <Button size="sm">Procesar</Button>
                                </Link>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="orders.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay pre-órdenes para los filtros seleccionados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
