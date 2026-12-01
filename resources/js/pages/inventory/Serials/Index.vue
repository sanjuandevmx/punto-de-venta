<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Barcode } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { index as inventoryIndex } from '@/routes/inventory';
import {
    create as createSerial,
    index as serialsIndex,
} from '@/routes/inventory/serials';
import type { PendingSerialRow, SerialHistoryEntry } from '@/types';

type WarehouseOption = { id: number; name: string };

const props = defineProps<{
    warehouses: WarehouseOption[];
    filters: { q: string; warehouse_id: string | null };
    totals: { pending: number; assigned: number; sold: number };
    pending: PendingSerialRow[];
    serials: SerialHistoryEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventario', href: inventoryIndex() },
            { title: 'Trazabilidad' },
        ],
    },
});

const { can } = usePermissions();

const filters = useForm({ ...props.filters });

const applyFilters = (): void => {
    filters.get(serialsIndex().url, {
        preserveState: true,
        replace: true,
    });
};

const statusLabel = (status: string): string =>
    ({ activo: 'Activo', vendido: 'Vendido' })[status] ?? status;
</script>

<template>
    <Head title="Trazabilidad" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Trazabilidad de productos"
            description="Asigna números de serie y consulta su historial"
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <div
                class="rounded-xl border p-4"
                :class="
                    totals.pending > 0
                        ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30'
                        : 'bg-background'
                "
            >
                <div class="text-sm text-muted-foreground">
                    Sin trazabilidad
                </div>
                <div
                    class="mt-1 text-2xl font-semibold"
                    :class="
                        totals.pending > 0
                            ? 'text-amber-700 dark:text-amber-300'
                            : ''
                    "
                >
                    {{ totals.pending }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">Series activos</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ totals.assigned }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">Series vendidos</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ totals.sold }}
                </div>
            </div>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-background p-4 md:grid-cols-[1fr_1fr_auto]"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <Label for="serial-q">Producto o serie</Label>
                <Input
                    id="serial-q"
                    v-model="filters.q"
                    placeholder="Nombre, SKU o número de serie"
                />
            </div>
            <div class="grid gap-2">
                <Label for="serial-warehouse">Almacén</Label>
                <select
                    id="serial-warehouse"
                    v-model="filters.warehouse_id"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option value="">Todos</option>
                    <option
                        v-for="warehouse in warehouses"
                        :key="warehouse.id"
                        :value="warehouse.id"
                    >
                        {{ warehouse.name }}
                    </option>
                </select>
            </div>
            <div class="flex items-end">
                <Button type="submit" size="sm">Filtrar</Button>
            </div>
        </form>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <div class="flex items-center gap-2 border-b px-4 py-3 font-medium">
                <Barcode class="h-4 w-4" />
                Productos sin trazabilidad
            </div>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Producto</th>
                        <th class="px-4 py-2 font-medium">Almacén</th>
                        <th class="px-4 py-2 text-right font-medium">Stock</th>
                        <th class="px-4 py-2 text-right font-medium">
                            Con serie
                        </th>
                        <th class="px-4 py-2 text-right font-medium">
                            Pendientes
                        </th>
                        <th class="px-4 py-2 text-right font-medium">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in pending"
                        :key="`${row.product_id}-${row.warehouse_id}`"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2">
                            {{ row.product }}
                            <span v-if="row.sku" class="text-muted-foreground">
                                ({{ row.sku }})
                            </span>
                        </td>
                        <td class="px-4 py-2">{{ row.warehouse }}</td>
                        <td class="px-4 py-2 text-right">{{ row.quantity }}</td>
                        <td class="px-4 py-2 text-right">{{ row.assigned }}</td>
                        <td
                            class="px-4 py-2 text-right font-medium text-amber-700 dark:text-amber-300"
                        >
                            {{ row.pending }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            <Link
                                v-if="can('inventory.update')"
                                :href="
                                    createSerial({
                                        query: {
                                            product_id: row.product_id,
                                            warehouse_id: row.warehouse_id,
                                        },
                                    }).url
                                "
                            >
                                <Button size="sm" variant="outline">
                                    Asignar series
                                </Button>
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="pending.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay productos pendientes de trazabilidad.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">
                Historial de números de serie
            </h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Serie</th>
                        <th class="px-4 py-2 font-medium">Producto</th>
                        <th class="px-4 py-2 font-medium">Almacén</th>
                        <th class="px-4 py-2 font-medium">Estado</th>
                        <th class="px-4 py-2 font-medium">Venta</th>
                        <th class="px-4 py-2 font-medium">Transferencia</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="serial in serials"
                        :key="serial.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2 font-medium">
                            {{ serial.serial_number }}
                        </td>
                        <td class="px-4 py-2">{{ serial.product }}</td>
                        <td class="px-4 py-2">{{ serial.warehouse }}</td>
                        <td class="px-4 py-2">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    serial.status === 'activo'
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                ]"
                            >
                                {{ statusLabel(serial.status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2">
                            {{ serial.sale_folio ?? '—' }}
                        </td>
                        <td class="px-4 py-2">{{ serial.transfer ?? '—' }}</td>
                    </tr>
                    <tr v-if="serials.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay números de serie registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
