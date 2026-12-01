<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRightLeft } from '@lucide/vue';
import { computed, watch } from 'vue';
import InventoryController from '@/actions/App/Http/Controllers/InventoryController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as inventoryIndex } from '@/routes/inventory';
import type { SerialOption, TransferProduct, TransferStock } from '@/types';

type WarehouseOption = {
    id: number;
    name: string;
    code: string;
    type: string;
};

const props = defineProps<{
    warehouses: WarehouseOption[];
    products: TransferProduct[];
    stocks: TransferStock[];
    serials: SerialOption[];
    mainWarehouseId: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventario', href: inventoryIndex() },
            { title: 'Nueva transferencia' },
        ],
    },
});

const form = useForm({
    product_id: props.products[0]?.id ?? null,
    from_warehouse_id: props.mainWarehouseId,
    to_warehouse_id:
        props.warehouses.find(
            (warehouse) => warehouse.id !== props.mainWarehouseId,
        )?.id ?? null,
    quantity: 1,
    notes: '',
    serial_numbers: [] as string[],
});

const available = computed<number>(() => {
    const stock = props.stocks.find(
        (candidate) =>
            candidate.product_id === form.product_id &&
            candidate.warehouse_id === form.from_warehouse_id,
    );

    return stock?.quantity ?? 0;
});

const availableSerials = computed<SerialOption[]>(() =>
    props.serials.filter(
        (serial) =>
            serial.product_id === form.product_id &&
            serial.warehouse_id === form.from_warehouse_id,
    ),
);

const requiredSerials = computed<number>(() =>
    Math.min(Number(form.quantity), availableSerials.value.length),
);

const serialsReady = computed<boolean>(
    () => form.serial_numbers.length === requiredSerials.value,
);

const toggleSerial = (serialNumber: string): void => {
    const index = form.serial_numbers.indexOf(serialNumber);

    if (index === -1) {
        form.serial_numbers.push(serialNumber);
    } else {
        form.serial_numbers.splice(index, 1);
    }
};

const willBeNegative = computed<boolean>(
    () => Number(form.quantity) > available.value,
);

const canTransfer = computed<boolean>(
    () =>
        props.warehouses.length > 1 &&
        form.from_warehouse_id !== form.to_warehouse_id &&
        serialsReady.value,
);

watch([() => form.product_id, () => form.from_warehouse_id], () => {
    form.serial_numbers = [];
});

const warehouseName = (id: number | null): string =>
    props.warehouses.find((warehouse) => warehouse.id === id)?.name ?? '—';

const submit = (): void => {
    form.post(InventoryController.storeTransfer.url());
};
</script>

<template>
    <Head title="Nueva transferencia" />

    <div class="flex max-w-3xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nueva transferencia"
            description="Distribuye productos desde matriz o entre almacenes"
        />

        <div
            class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200"
        >
            Las compras siempre entran a matriz. Esta transferencia descuenta
            del almacén de origen y suma al de destino, dejando constancia en el
            historial de entradas y salidas.
        </div>

        <form
            class="space-y-6 rounded-xl border bg-background p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="product_id">Producto</Label>
                    <select
                        id="product_id"
                        v-model.number="form.product_id"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option :value="null" disabled>
                            Selecciona un producto
                        </option>
                        <option
                            v-for="product in products"
                            :key="product.id"
                            :value="product.id"
                        >
                            {{ product.name }}
                            <template v-if="product.sku">
                                ({{ product.sku }})
                            </template>
                        </option>
                    </select>
                    <InputError :message="form.errors.product_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="quantity">Cantidad</Label>
                    <Input
                        id="quantity"
                        v-model.number="form.quantity"
                        type="number"
                        min="1"
                        required
                    />
                    <InputError :message="form.errors.quantity" />
                </div>
            </div>

            <div class="grid items-end gap-4 md:grid-cols-[1fr_auto_1fr]">
                <div class="grid gap-2">
                    <Label for="from_warehouse_id">Origen</Label>
                    <select
                        id="from_warehouse_id"
                        v-model.number="form.from_warehouse_id"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option
                            v-for="warehouse in warehouses"
                            :key="warehouse.id"
                            :value="warehouse.id"
                        >
                            {{ warehouse.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.from_warehouse_id" />
                </div>

                <ArrowRightLeft
                    class="mx-auto mb-2 h-4 w-4 text-muted-foreground"
                />

                <div class="grid gap-2">
                    <Label for="to_warehouse_id">Destino</Label>
                    <select
                        id="to_warehouse_id"
                        v-model.number="form.to_warehouse_id"
                        required
                        class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    >
                        <option :value="null" disabled>
                            Selecciona un destino
                        </option>
                        <option
                            v-for="warehouse in warehouses"
                            :key="warehouse.id"
                            :value="warehouse.id"
                        >
                            {{ warehouse.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.to_warehouse_id" />
                </div>
            </div>

            <div class="rounded-lg border bg-muted/30 p-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-muted-foreground">
                        Existencia en
                        {{ warehouseName(form.from_warehouse_id) }}
                    </span>
                    <span
                        :class="
                            available < 0
                                ? 'text-red-600 dark:text-red-400'
                                : 'font-medium'
                        "
                    >
                        {{ available }}
                    </span>
                </div>
                <p
                    v-if="willBeNegative"
                    class="mt-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    La existencia quedará en negativo. El sistema lo permite y
                    lo mostrará en el reporte de inventario.
                </p>
            </div>

            <div
                v-if="availableSerials.length > 0"
                class="rounded-lg border bg-muted/20 p-4"
            >
                <div class="mb-2 text-sm font-medium">
                    Números de serie a trasladar
                    <span class="text-muted-foreground">
                        ({{ form.serial_numbers.length }} /
                        {{ requiredSerials }} requeridos)
                    </span>
                </div>
                <div class="flex max-h-32 flex-wrap gap-2 overflow-y-auto">
                    <label
                        v-for="serial in availableSerials"
                        :key="serial.id"
                        class="flex items-center gap-1.5 rounded border bg-background px-2 py-1 text-xs"
                    >
                        <input
                            type="checkbox"
                            :checked="
                                form.serial_numbers.includes(
                                    serial.serial_number,
                                )
                            "
                            @change="toggleSerial(serial.serial_number)"
                        />
                        {{ serial.serial_number }}
                    </label>
                </div>
                <InputError :message="form.errors.serial_numbers" />
            </div>

            <div class="grid gap-2">
                <Label for="notes">Observaciones (opcional)</Label>
                <textarea
                    id="notes"
                    v-model="form.notes"
                    rows="3"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="form.errors.notes" />
            </div>

            <div
                v-if="warehouses.length < 2"
                class="text-sm text-amber-700 dark:text-amber-300"
            >
                Necesitas al menos una sucursal o almacén además de la matriz
                para registrar una transferencia.
            </div>

            <div class="flex items-center gap-4">
                <Button
                    type="submit"
                    :disabled="form.processing || !canTransfer"
                >
                    Registrar transferencia
                </Button>
                <Link :href="inventoryIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </form>
    </div>
</template>
