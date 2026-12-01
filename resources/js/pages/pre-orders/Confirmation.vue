<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { ticket as saleTicket } from '@/routes/sales';
import { index as preOrdersIndexRoute } from '@/routes/pre-orders';

defineProps<{
    sale: {
        id: number;
        folio: string;
        total: string;
        payment_method: string;
        user: string;
    };
    preOrderFolio: string;
    paymentMethods: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pre-órdenes', href: preOrdersIndexRoute() },
            { title: 'Venta formalizada' },
        ],
    },
});
</script>

<template>
    <Head title="Venta formalizada" />

    <div class="mx-auto max-w-2xl space-y-6">
        <Heading
            variant="small"
            title="Venta formalizada"
            description="La pre-orden fue convertida en una venta formal"
        />

        <div class="space-y-4 rounded-xl border bg-background p-6">
            <div class="flex justify-between">
                <span class="text-muted-foreground">Folio de venta</span>
                <span class="font-semibold">{{ sale.folio }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted-foreground">Folio de pre-orden</span>
                <span class="font-medium">{{ preOrderFolio }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted-foreground">Total cobrado</span>
                <span class="text-xl font-semibold">
                    {{ Number(sale.total).toFixed(2) }}
                </span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted-foreground">Forma de pago</span>
                <span>
                    {{
                        paymentMethods[sale.payment_method] ??
                        sale.payment_method
                    }}
                </span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted-foreground">Formalizó</span>
                <span>{{ sale.user }}</span>
            </div>

            <div class="flex flex-wrap gap-3 border-t pt-4">
                <a :href="saleTicket(sale.id).url" target="_blank">
                    <Button>
                        <Printer class="mr-1 h-4 w-4" />
                        IMPRIMIR TICKET
                    </Button>
                </a>
                <Link :href="preOrdersIndexRoute()">
                    <Button variant="outline">FINALIZAR SIN IMPRIMIR</Button>
                </Link>
            </div>
        </div>
    </div>
</template>
