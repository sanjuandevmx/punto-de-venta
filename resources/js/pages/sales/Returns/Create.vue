<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { RotateCcw } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as salesIndex } from '@/routes/sales';
import { store as storeReturn } from '@/routes/sales/returns';

type ReturnItem = {
    id: number;
    product: string;
    quantity: number;
    unit_price: string;
    returned_quantity: number;
    available_to_return: number;
};

const props = defineProps<{
    sale: {
        id: number;
        folio: string;
        warehouse: string;
    };
    items: ReturnItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Ventas', href: salesIndex() },
            { title: 'Nueva devolución' },
        ],
    },
});

const form = useForm({
    reason: '',
    items: props.items.map((item) => ({
        sale_item_id: item.id,
        quantity: 0,
    })),
});

const money = (value: string): string => Number(value).toFixed(2);

const total = () =>
    form.items.reduce((sum, item) => {
        const source = props.items.find(
            (candidate) => candidate.id === item.sale_item_id,
        );

        return (
            sum + Number(source?.unit_price ?? 0) * Number(item.quantity || 0)
        );
    }, 0);

const submit = (): void => {
    form.transform((data) => ({
        reason: data.reason,
        items: data.items.filter((item) => Number(item.quantity) > 0),
    })).post(storeReturn(props.sale.id).url());
};
</script>

<template>
    <Head title="Nueva devolución" />

    <div class="flex max-w-3xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nueva devolución"
            :description="`Venta ${props.sale.folio} · ${props.sale.warehouse}`"
        />

        <div
            class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
        >
            Las unidades devueltas vuelven al inventario de
            <strong>{{ props.sale.warehouse }}</strong> y quedan registradas en
            el historial y en los reportes.
        </div>

        <form
            class="space-y-6 rounded-xl border bg-background p-5"
            @submit.prevent="submit"
        >
            <div class="space-y-3">
                <div
                    v-for="(item, index) in props.items"
                    :key="item.id"
                    class="grid items-center gap-3 rounded-lg border p-3 md:grid-cols-[minmax(0,2fr)_9rem_7rem]"
                >
                    <div>
                        <div class="font-medium">{{ item.product }}</div>
                        <div class="text-xs text-muted-foreground">
                            {{ money(item.unit_price) }}. Devueltas:
                            {{ item.returned_quantity }} / {{ item.quantity }}
                        </div>
                    </div>

                    <div class="grid gap-1">
                        <Label :for="`return-${item.id}`">Cantidad</Label>
                        <Input
                            :id="`return-${item.id}`"
                            v-model.number="form.items[index].quantity"
                            type="number"
                            min="0"
                            :max="item.available_to_return"
                            :disabled="item.available_to_return === 0"
                        />
                    </div>

                    <div class="text-right">
                        <div class="text-xs text-muted-foreground">
                            Disponibles
                        </div>
                        <div class="font-medium">
                            {{ item.available_to_return }}
                        </div>
                    </div>
                </div>
            </div>

            <InputError :message="form.errors.items" />

            <div class="grid gap-2">
                <Label for="reason">Motivo (opcional)</Label>
                <textarea
                    id="reason"
                    v-model="form.reason"
                    rows="3"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="form.errors.reason" />
            </div>

            <div class="flex items-center justify-between border-t pt-4">
                <div class="text-sm">
                    <span class="text-muted-foreground"
                        >Total a devolver:
                    </span>
                    <span class="font-semibold">{{
                        money(String(total()))
                    }}</span>
                </div>
                <div class="flex items-center gap-4">
                    <Link :href="salesIndex()">
                        <Button type="button" variant="ghost">Cancelar</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing || total() <= 0"
                    >
                        <RotateCcw class="mr-1 h-4 w-4" />
                        Registrar devolución
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
