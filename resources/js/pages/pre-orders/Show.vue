<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    cancel as cancelPreOrder,
    create as createPreOrder,
    index as preOrdersIndex,
    process as processPreOrder,
    receipt as preOrderReceipt,
} from '@/routes/pre-orders';
import type {
    PreOrderAuditView,
    PreOrderDetail,
    PreOrderItemView,
} from '@/types';

const props = defineProps<{
    order: PreOrderDetail;
    items: PreOrderItemView[];
    audits: PreOrderAuditView[];
    canProcess: boolean;
    canCancel: boolean;
    canCreate: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pre-órdenes', href: preOrdersIndex() },
            { title: 'Pre-orden' },
        ],
    },
});

const money = (value: string | number): string => Number(value).toFixed(2);

const cancel = (): void => {
    const reason = prompt('Motivo de la cancelación (opcional):') ?? '';

    router.post(cancelPreOrder(props.order.id).url, { reason });
};
</script>

<template>
    <Head :title="`Pre-orden ${props.order.folio}`" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <Heading
                variant="small"
                :title="props.order.folio"
                :description="`Generada por ${props.order.cashier} en ${props.order.warehouse}`"
            />
            <div class="flex flex-wrap gap-2">
                <a :href="preOrderReceipt(props.order.id).url" target="_blank">
                    <Button variant="outline" size="sm">
                        <Printer class="mr-1 h-4 w-4" />
                        Imprimir comprobante
                    </Button>
                </a>
                <Link v-if="canCreate" :href="createPreOrder()">
                    <Button variant="outline" size="sm">Nueva pre-orden</Button>
                </Link>
                <Link
                    v-if="
                        canProcess &&
                        ['PENDIENTE', 'EN_PROCESO'].includes(
                            props.order.status,
                        ) &&
                        !props.order.sale_folio
                    "
                    :href="processPreOrder(props.order.id).url"
                >
                    <Button size="sm">PROCESAR VENTA</Button>
                </Link>
                <Button
                    v-if="
                        canCancel &&
                        !['COMPLETADA', 'CANCELADA', 'VENCIDA'].includes(
                            props.order.status,
                        )
                    "
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="cancel"
                >
                    Cancelar orden
                </Button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <div class="rounded-xl border bg-background p-4 text-sm">
                <div class="text-muted-foreground">Estado</div>
                <div class="mt-1 font-semibold">{{ props.order.status }}</div>
            </div>
            <div class="rounded-xl border bg-background p-4 text-sm">
                <div class="text-muted-foreground">Fecha</div>
                <div class="mt-1">
                    {{ new Date(props.order.created_at).toLocaleString() }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4 text-sm">
                <div class="text-muted-foreground">Subtotal / Impuestos</div>
                <div class="mt-1 font-semibold">
                    {{ money(props.order.subtotal) }} /
                    {{ money(props.order.tax) }}
                </div>
            </div>
            <div class="rounded-xl border bg-background p-4 text-sm">
                <div class="text-muted-foreground">Total</div>
                <div class="mt-1 text-xl font-semibold">
                    {{ money(props.order.total) }}
                </div>
            </div>
        </div>

        <div
            v-if="props.order.sale_folio"
            class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200"
        >
            Formalizada como venta
            <strong>{{ props.order.sale_folio }}</strong>.
        </div>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">Productos</h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Producto</th>
                        <th class="px-4 py-2 text-right font-medium">Cant.</th>
                        <th class="px-4 py-2 text-right font-medium">Precio</th>
                        <th class="px-4 py-2 text-right font-medium">
                            Impuesto
                        </th>
                        <th class="px-4 py-2 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in items"
                        :key="item.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2">
                            {{ item.product }}
                            <span v-if="item.sku" class="text-muted-foreground">
                                ({{ item.sku }})
                            </span>
                            <span
                                v-if="item.serials && item.serials.length > 0"
                                class="block text-xs text-muted-foreground"
                            >
                                Series: {{ item.serials.join(', ') }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ item.quantity }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ money(item.unit_price) }}
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ money(item.tax_amount ?? 0) }}
                        </td>
                        <td class="px-4 py-2 text-right font-medium">
                            {{ money(item.total) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="overflow-x-auto rounded-xl border bg-background">
            <h3 class="border-b px-4 py-3 font-medium">Bitácora</h3>
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Fecha</th>
                        <th class="px-4 py-2 font-medium">Acción</th>
                        <th class="px-4 py-2 font-medium">Usuario</th>
                        <th class="px-4 py-2 font-medium">Cambios</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="audit in audits"
                        :key="audit.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-2">
                            {{ new Date(audit.created_at).toLocaleString() }}
                        </td>
                        <td class="px-4 py-2">{{ audit.action }}</td>
                        <td class="px-4 py-2">{{ audit.user }}</td>
                        <td class="px-4 py-2 text-xs text-muted-foreground">
                            {{ JSON.stringify(audit.old_values) }} →
                            {{ JSON.stringify(audit.new_values) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
