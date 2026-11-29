<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Pencil,
    Plus,
    PowerOff,
    Warehouse as WarehouseIcon,
} from '@lucide/vue';
import WarehouseController from '@/actions/App/Http/Controllers/WarehouseController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import {
    create as createWarehouse,
    index as warehousesIndex,
} from '@/routes/warehouses';
import type { Warehouse } from '@/types';

defineProps<{ warehouses: Warehouse[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Almacenes', href: warehousesIndex() }],
    },
});

const { can } = usePermissions();

const typeLabel = (type: string): string =>
    ({
        matriz: 'Matriz',
        sucursal: 'Sucursal',
        almacen: 'Almacén',
    })[type] ?? type;

const deactivate = (warehouse: Warehouse): void => {
    if (confirm(`¿Desactivar ${warehouse.name}?`)) {
        router.delete(WarehouseController.destroy.url(warehouse.id));
    }
};
</script>

<template>
    <Head title="Almacenes" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Almacenes"
                description="Matriz, sucursales y almacenes del sistema"
            />
            <Link v-if="can('inventory.create')" :href="createWarehouse()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nuevo almacén
                </Button>
            </Link>
        </div>

        <div
            class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
        >
            La matriz es el almacén central: todas las facturas de compra
            incrementan sus existencias. Desde ahí se distribuyen los productos
            a las sucursales y almacenes.
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Almacén</th>
                        <th class="px-4 py-3 font-medium">Código</th>
                        <th class="px-4 py-3 font-medium">Tipo</th>
                        <th class="px-4 py-3 font-medium">Productos</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="warehouse in warehouses"
                        :key="warehouse.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2 font-medium">
                                <WarehouseIcon class="h-4 w-4" />
                                {{ warehouse.name }}
                                <span
                                    v-if="warehouse.is_main"
                                    class="rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary"
                                >
                                    Central
                                </span>
                            </div>
                            <div
                                v-if="warehouse.address"
                                class="text-muted-foreground"
                            >
                                {{ warehouse.address }}
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ warehouse.code }}</td>
                        <td class="px-4 py-3">
                            {{ typeLabel(warehouse.type) }}
                        </td>
                        <td class="px-4 py-3">
                            {{ warehouse.products_count ?? 0 }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    warehouse.active
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                ]"
                            >
                                {{
                                    warehouse.active ? 'Activo' : 'Desactivado'
                                }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Link
                                    v-if="
                                        can('inventory.update') &&
                                        !warehouse.is_main
                                    "
                                    :href="
                                        WarehouseController.edit.url(
                                            warehouse.id,
                                        )
                                    "
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Editar"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </Link>
                                <Button
                                    v-if="
                                        warehouse.active &&
                                        !warehouse.is_main &&
                                        can('inventory.update')
                                    "
                                    variant="ghost"
                                    size="sm"
                                    title="Desactivar"
                                    @click="deactivate(warehouse)"
                                >
                                    <PowerOff class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
