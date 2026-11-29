<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, PowerOff } from '@lucide/vue';
import SupplierController from '@/actions/App/Http/Controllers/SupplierController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import {
    create as createSupplier,
    index as suppliersIndex,
} from '@/routes/suppliers';
import type { Supplier } from '@/types';

defineProps<{ suppliers: Supplier[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Proveedores', href: suppliersIndex() }],
    },
});

const { can } = usePermissions();

const deactivate = (supplier: Supplier): void => {
    if (confirm(`¿Desactivar al proveedor ${supplier.name}?`)) {
        router.delete(SupplierController.destroy.url(supplier.id));
    }
};
</script>

<template>
    <Head title="Proveedores" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Proveedores"
                description="Registra a los proveedores de tus compras"
            />
            <Link v-if="can('purchases.create')" :href="createSupplier()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nuevo proveedor
                </Button>
            </Link>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Proveedor</th>
                        <th class="px-4 py-3 font-medium">RFC</th>
                        <th class="px-4 py-3 font-medium">Contacto</th>
                        <th class="px-4 py-3 font-medium">Compras</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="supplier in suppliers"
                        :key="supplier.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ supplier.name }}</div>
                            <div
                                v-if="supplier.email"
                                class="text-muted-foreground"
                            >
                                {{ supplier.email }}
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ supplier.rfc ?? '—' }}</td>
                        <td class="px-4 py-3">
                            {{ supplier.contact_name ?? '—' }}
                            <span
                                v-if="supplier.phone"
                                class="text-muted-foreground"
                            >
                                · {{ supplier.phone }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            {{ supplier.purchases_count ?? 0 }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    supplier.active
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                ]"
                            >
                                {{ supplier.active ? 'Activo' : 'Desactivado' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Link
                                    v-if="can('purchases.update')"
                                    :href="
                                        SupplierController.edit.url(supplier.id)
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
                                        supplier.active &&
                                        can('purchases.update')
                                    "
                                    variant="ghost"
                                    size="sm"
                                    title="Desactivar"
                                    @click="deactivate(supplier)"
                                >
                                    <PowerOff class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="suppliers.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay proveedores registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
