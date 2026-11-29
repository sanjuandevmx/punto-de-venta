<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Printer } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    create as createPurchase,
    index as purchasesIndex,
    ticket as purchaseTicket,
} from '@/routes/purchases';
import { usePermissions } from '@/composables/usePermissions';
import type { Purchase } from '@/types';

defineProps<{ purchases: Purchase[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Compras', href: purchasesIndex() }],
    },
});

const { can } = usePermissions();
const money = (value: string): string => Number(value).toFixed(2);
</script>

<template>
    <Head title="Compras" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Compras"
                description="Facturas recibidas de proveedores"
            />
            <Link v-if="can('purchases.create')" :href="createPurchase()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nueva compra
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
                        <th class="px-4 py-3 font-medium">Proveedor</th>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Artículos</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Subtotal
                        </th>
                        <th class="px-4 py-3 text-right font-medium">
                            Impuestos
                        </th>
                        <th class="px-4 py-3 text-right font-medium">Total</th>
                        <th class="px-4 py-3 font-medium">Registró</th>
                        <th class="px-4 py-3 text-right font-medium">Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="purchase in purchases"
                        :key="purchase.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">
                            {{ purchase.folio }}
                        </td>
                        <td class="px-4 py-3">{{ purchase.supplier }}</td>
                        <td class="px-4 py-3">{{ purchase.purchase_date }}</td>
                        <td class="px-4 py-3">{{ purchase.items_count }}</td>
                        <td class="px-4 py-3 text-right">
                            {{ money(purchase.subtotal) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            {{ money(purchase.taxes) }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ money(purchase.total) }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ purchase.user }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                :href="purchaseTicket.url(purchase.id)"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 text-sm underline underline-offset-4"
                            >
                                <Printer class="h-4 w-4" />
                                Ver
                            </a>
                        </td>
                    </tr>
                    <tr v-if="purchases.length === 0">
                        <td
                            colspan="9"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay compras registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
