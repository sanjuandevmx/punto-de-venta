<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRightLeft, Boxes, Warehouse as WarehouseIcon } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { index as inventoryIndex } from '@/routes/inventory';
import { index as serialsIndex } from '@/routes/inventory/serials';
import { create as createTransfer } from '@/routes/inventory/transfers';
import { index as warehousesIndex } from '@/routes/warehouses';
import type {
    InventoryFilters,
    InventoryMovementEntry,
    StockItem,
    Warehouse,
} from '@/types';

const props = defineProps<{
    warehouses: Warehouse[];
    filters: InventoryFilters;
    totals: {
        products: number;
        negative: number;
        warehouses: number;
        pending_serials: number;
    };
    stocks: StockItem[];
    movements: InventoryMovementEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Inventario', href: inventoryIndex() }],
    },
});

const { can } = usePermissions();

const filters = useForm({ ...props.filters });

const applyFilters = (): void => {
    filters.get(inventoryIndex().url, {
        preserveState: true,
        replace: true,
    });
};

const clearFilters = (): void => {
    filters.reset({
        warehouse_id: null,
        q: '',
        type: '',
        negative_only: false,
    });
    applyFilters();
};

const movementLabel = (type: string): string =>
    ({ entrada: 'Entrada', salida: 'Salida' })[type] ?? type;

const referenceLabel = (movement: InventoryMovementEntry): string => {
    if (!movement.reference_type) {
        return '—';
    }

    const names: Record<string, string> = {
        Purchase: 'Compra',
        InventoryTransfer: 'Transferencia',
        'App\\Models\\Purchase': 'Compra',
        'App\\Models\\InventoryTransfer': 'Transferencia',
    };

    return `${names[movement.reference_type] ?? movement.reference_type} #${movement.reference_id}`;
};
</script>

<template>
    <Head title="Inventario" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Inventario"
                description="Existencias por almacén y historial de entradas y salidas"
            />
            <div class="flex flex-wrap gap-2">
                <Link :href="serialsIndex()">
                    <Button variant="outline" size="sm"> Trazabilidad </Button>
                </Link>
                <Link :href="warehousesIndex()">
                    <Button variant="outline" size="sm">
                        <WarehouseIcon class="mr-1 h-4 w-4" />
                        Almacenes
                    </Button>
                </Link>
                <Link v-if="can('inventory.create')" :href="createTransfer()">
                    <Button size="sm">
                        <ArrowRightLeft class="mr-1 h-4 w-4" />
                        Nueva transferencia
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">
                    Productos con stock
                </div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ totals.products }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4">
                <div class="text-sm text-muted-foreground">
                    Almacenes activos
                </div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ totals.warehouses }}
                </div>
            </div>
            <div
                class="rounded-xl border p-4"
                :class="
                    totals.negative > 0
                        ? 'border-red-300 bg-red-50 dark:border-red-900 dark:bg-red-950/30'
                        : 'bg-background'
                "
            >
                <div class="text-sm text-muted-foreground">
                    Existencias negativas
                </div>
                <div
                    class="mt-1 text-2xl font-semibold"
                    :class="
                        totals.negative > 0
                            ? 'text-red-700 dark:text-red-300'
                            : ''
                    "
                >
                    {{ totals.negative }}
                </div>
            </div>
            <Link :href="serialsIndex()">
                <div
                    class="h-full rounded-xl border p-4 transition-colors hover:bg-accent/50"
                    :class="
                        totals.pending_serials > 0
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
                            totals.pending_serials > 0
                                ? 'text-amber-700 dark:text-amber-300'
                                : ''
                        "
                    >
                        {{ totals.pending_serials }}
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        Unidades sin número de serie →
                    </div>
                </div>
            </Link>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-background p-4 md:grid-cols-[1.2fr_1fr_1fr_auto_auto]"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <Label for="filter-q">Producto</Label>
                <Input
                    id="filter-q"
                    v-model="filters.q"
                    placeholder="Nombre o SKU"
                />
            </div>
            <div class="grid gap-2">
                <Label for="filter-warehouse">Almacén</Label>
                <select
                    id="filter-warehouse"
                    v-model="filters.warehouse_id"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option :value="null">Todos</option>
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
                <Label for="filter-type">Movimiento</Label>
                <select
                    id="filter-type"
                    v-model="filters.type"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option value="">Todos</option>
                    <option value="entrada">Entradas</option>
                    <option value="salida">Salidas</option>
                </select>
            </div>
            <label class="flex items-end gap-2 pb-2 text-sm">
                <input
                    v-model="filters.negative_only"
                    type="checkbox"
                    class="h-4 w-4 rounded border-input"
                />
                Solo negativos
            </label>
            <div class="flex items-end gap-2">
                <Button type="submit" size="sm">Filtrar</Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="clearFilters"
                >
                    Limpiar
                </Button>
            </div>
        </form>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <div class="flex items-center gap-2 border-b px-4 py-3 font-medium">
                <Boxes class="h-4 w-4" />
                Existencias
            </div>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Producto</th>
                        <th class="px-4 py-3 font-medium">Almacén</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Existencia
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="stock in stocks"
                        :key="stock.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3">
                            {{ stock.product }}
                            <span class="text-muted-foreground">
                                ({{ stock.unit }})
                            </span>
                            <span
                                v-if="stock.sku"
                                class="ml-1 text-xs text-muted-foreground"
                            >
                                · {{ stock.sku }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ stock.warehouse }}</td>
                        <td
                            class="px-4 py-3 text-right font-medium"
                            :class="
                                stock.negative
                                    ? 'text-red-700 dark:text-red-300'
                                    : ''
                            "
                        >
                            {{ stock.quantity }}
                            <span v-if="stock.negative" class="ml-1 text-xs">
                                negativo
                            </span>
                        </td>
                    </tr>
                    <tr v-if="stocks.length === 0">
                        <td
                            colspan="3"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay existencias para los filtros seleccionados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">
                Historial de entradas y salidas
            </h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Producto</th>
                        <th class="px-4 py-3 font-medium">Almacén</th>
                        <th class="px-4 py-3 font-medium">Tipo</th>
                        <th class="px-4 py-3 text-right font-medium">Cant.</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Anterior
                        </th>
                        <th class="px-4 py-3 text-right font-medium">Nuevo</th>
                        <th class="px-4 py-3 font-medium">Referencia</th>
                        <th class="px-4 py-3 font-medium">Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="movement in movements"
                        :key="movement.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 text-muted-foreground">
                            {{
                                movement.created_at
                                    ? new Date(
                                          movement.created_at,
                                      ).toLocaleString()
                                    : '—'
                            }}
                        </td>
                        <td class="px-4 py-3">{{ movement.product }}</td>
                        <td class="px-4 py-3">{{ movement.warehouse }}</td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    movement.type === 'entrada'
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                ]"
                            >
                                {{ movementLabel(movement.type) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ movement.quantity }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            {{ movement.previous_quantity }}
                        </td>
                        <td
                            class="px-4 py-3 text-right font-medium"
                            :class="
                                movement.new_quantity < 0
                                    ? 'text-red-700 dark:text-red-300'
                                    : ''
                            "
                        >
                            {{ movement.new_quantity }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ referenceLabel(movement) }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ movement.user }}
                        </td>
                    </tr>
                    <tr v-if="movements.length === 0">
                        <td
                            colspan="9"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay movimientos registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
