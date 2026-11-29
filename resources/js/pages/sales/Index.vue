<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, RotateCcw, XCircle } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import {
    index as salesIndex,
    create as createSale,
    ticket as saleTicket,
    cancel as cancelSale,
} from '@/routes/sales';
import { create as createReturn } from '@/routes/sales/returns';
import type { Sale } from '@/types';

defineProps<{
    sales: Sale[];
    paymentMethods: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ventas', href: salesIndex() }],
    },
});

const { can } = usePermissions();

const cancel = (sale: Sale): void => {
    const reason = prompt('Motivo de la cancelación (opcional):') ?? '';

    if (
        confirm(
            `¿Cancelar la venta ${sale.folio}? Se restaurarán las existencias.`,
        )
    ) {
        router.post(cancelSale(sale.id).url, { reason });
    }
};
</script>

<template>
    <Head title="Ventas" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Ventas"
                description="Historial de operaciones registradas en el punto de venta"
            />
            <Link :href="createSale()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nueva venta
                </Button>
            </Link>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Folio</th>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Almacén</th>
                        <th class="px-4 py-3 font-medium">Pago</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 font-medium">Artículos</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Descuento
                        </th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                        <th class="px-4 py-3 font-medium">Cajero</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sale in sales"
                        :key="sale.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">{{ sale.folio }}</td>
                        <td class="px-4 py-3">{{ sale.sale_date }}</td>
                        <td class="px-4 py-3">{{ sale.warehouse }}</td>
                        <td class="px-4 py-3">
                            {{
                                paymentMethods[sale.payment_method] ??
                                sale.payment_method
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    sale.status === 'cancelada'
                                        ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                                        : 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
                                ]"
                            >
                                {{
                                    sale.status === 'cancelada'
                                        ? 'Cancelada'
                                        : 'Completada'
                                }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ sale.items_count }}</td>
                        <td class="px-4 py-3 text-right">
                            {{ Number(sale.discount_amount).toFixed(2) }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ Number(sale.total).toFixed(2) }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ sale.user }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-1">
                                <Link :href="saleTicket(sale.id).url">
                                    <Button variant="ghost" size="sm">
                                        Ticket
                                    </Button>
                                </Link>
                                <Link
                                    v-if="
                                        sale.status !== 'cancelada' &&
                                        can('sales.return')
                                    "
                                    :href="createReturn(sale.id).url"
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Devolver"
                                    >
                                        <RotateCcw class="h-4 w-4" />
                                    </Button>
                                </Link>
                                <Button
                                    v-if="
                                        sale.status !== 'cancelada' &&
                                        can('sales.cancel')
                                    "
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    title="Cancelar venta"
                                    @click="cancel(sale)"
                                >
                                    <XCircle class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="sales.length === 0">
                        <td
                            colspan="10"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay ventas registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
