<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { index as inventoryIndex } from '@/routes/inventory';
import type { InventoryMovementEntry, StockItem } from '@/types';

defineProps<{
    warehouse: string;
    stocks: StockItem[];
    movements: InventoryMovementEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Inventario', href: inventoryIndex() }],
    },
});
</script>

<template>
    <Head title="Inventario" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Inventario"
            :description="`Existencias y movimientos del almacén ${warehouse}`"
        />

        <section class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Producto</th>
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
                            <span class="text-muted-foreground"
                                >({{ stock.unit }})</span
                            >
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ stock.quantity }}
                        </td>
                    </tr>
                    <tr v-if="stocks.length === 0">
                        <td
                            colspan="2"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            Aún no hay existencias registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">Últimos movimientos</h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Producto</th>
                        <th class="px-4 py-3 font-medium">Tipo</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Cantidad
                        </th>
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
                        <td class="px-4 py-3">{{ movement.type }}</td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ movement.quantity > 0 ? '+' : ''
                            }}{{ movement.quantity }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{
                                movement.reference_type
                                    ? `${movement.reference_type} #${movement.reference_id}`
                                    : '—'
                            }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ movement.user }}
                        </td>
                    </tr>
                    <tr v-if="movements.length === 0">
                        <td
                            colspan="6"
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
