<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    complete as completePreOrder,
    index as preOrdersIndex,
    show as showPreOrder,
} from '@/routes/pre-orders';
import type { PreOrderDetail, PreOrderItemView } from '@/types';

const props = defineProps<{
    order: PreOrderDetail;
    items: PreOrderItemView[];
    paymentMethods: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pre-órdenes', href: preOrdersIndex() },
            { title: 'Cobro' },
        ],
    },
});

const form = useForm({
    payment_method: 'efectivo',
    cash_received: 0,
});

const money = (value: string | number): string => Number(value).toFixed(2);

const change = computed(() =>
    Math.max(
        0,
        round(Number(form.cash_received || 0) - Number(props.order.total)),
    ),
);

const round = (value: number): number => Math.round(value * 100) / 100;

const submit = (): void => {
    form.post(completePreOrder(props.order.id).url);
};
</script>

<template>
    <Head title="Cobrar pre-orden" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <form class="space-y-6" @submit.prevent="submit">
            <Heading
                variant="small"
                :title="`Cobrar ${props.order.folio}`"
                :description="`Generada por ${props.order.cashier}`"
            />

            <section class="rounded-xl border bg-background p-5">
                <h3 class="mb-4 font-medium">Resumen del pedido</h3>
                <table class="w-full text-sm">
                    <thead class="border-b text-left text-muted-foreground">
                        <tr>
                            <th class="py-2 font-medium">Producto</th>
                            <th class="py-2 text-right font-medium">Cant.</th>
                            <th class="py-2 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in props.items"
                            :key="item.product"
                            class="border-b last:border-0"
                        >
                            <td class="py-2">{{ item.product }}</td>
                            <td class="py-2 text-right">{{ item.quantity }}</td>
                            <td class="py-2 text-right">
                                {{ money(item.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="space-y-4 rounded-xl border bg-background p-5">
                <h3 class="font-medium">Forma de pago</h3>
                <div class="grid gap-2">
                    <Label for="payment_method">Método</Label>
                    <select
                        id="payment_method"
                        v-model="form.payment_method"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
                    >
                        <option
                            v-for="(label, method) in paymentMethods"
                            :key="method"
                            :value="method"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.payment_method" />
                </div>
                <div
                    v-if="form.payment_method === 'efectivo'"
                    class="grid gap-2"
                >
                    <Label for="cash_received">Importe recibido</Label>
                    <Input
                        id="cash_received"
                        v-model.number="form.cash_received"
                        type="number"
                        step="0.01"
                        min="0"
                    />
                    <InputError :message="form.errors.cash_received" />
                </div>
                <InputError :message="form.errors.pre_order" />
            </section>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing">
                    CONFIRMAR Y FINALIZAR VENTA
                </Button>
                <Link :href="showPreOrder(props.order.id).url">
                    <Button type="button" variant="ghost">Volver</Button>
                </Link>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="rounded-xl border bg-background p-5">
                <h3 class="mb-4 font-medium">Total a cobrar</h3>
                <div class="text-3xl font-semibold">
                    {{ money(props.order.total) }}
                </div>
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Subtotal</span>
                        <span>{{ money(props.order.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Impuestos</span>
                        <span>{{ money(props.order.tax) }}</span>
                    </div>
                </div>
            </div>
            <div
                v-if="form.payment_method === 'efectivo'"
                class="rounded-xl border bg-background p-5"
            >
                <div class="text-sm text-muted-foreground">Cambio</div>
                <div class="mt-1 text-2xl font-semibold">
                    {{ money(change) }}
                </div>
            </div>
        </aside>
    </div>
</template>
