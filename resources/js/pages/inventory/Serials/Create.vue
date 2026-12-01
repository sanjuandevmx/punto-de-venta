<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as inventoryIndex } from '@/routes/inventory';
import { index as serialsIndex, store } from '@/routes/inventory/serials';

const props = defineProps<{
    product: { id: number; name: string; sku: string | null; unit: string };
    warehouse: { id: number; name: string };
    pending: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Inventario', href: inventoryIndex() },
            { title: 'Trazabilidad', href: serialsIndex() },
            { title: 'Asignar series' },
        ],
    },
});

const form = useForm({
    product_id: props.product.id,
    warehouse_id: props.warehouse.id,
    notes: '',
    serials: [{ serial_number: '' }],
});

const addSerial = (): void => {
    if (form.serials.length < props.pending) {
        form.serials.push({ serial_number: '' });
    }
};

const removeSerial = (index: number): void => {
    if (form.serials.length > 1) {
        form.serials.splice(index, 1);
    }
};

const submit = (): void => {
    form.transform((data) => ({
        product_id: data.product_id,
        warehouse_id: data.warehouse_id,
        notes: data.notes,
        serials: data.serials.filter(
            (serial) => serial.serial_number.trim() !== '',
        ),
    })).post(store.url());
};
</script>

<template>
    <Head title="Asignar números de serie" />

    <div class="flex max-w-3xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Asignar números de serie"
            :description="`${props.product.name} · ${props.warehouse.name}`"
        />

        <div
            class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            Faltan <strong>{{ props.pending }}</strong> números de serie en este
            almacén. Puedes asignar parcialmente y continuar después.
        </div>

        <form
            class="space-y-6 rounded-xl border bg-background p-5"
            @submit.prevent="submit"
        >
            <div
                v-for="(serial, index) in form.serials"
                :key="index"
                class="grid gap-2"
            >
                <Label :for="`serial-${index}`"
                    >Número de serie {{ index + 1 }}</Label
                >
                <div class="flex gap-2">
                    <Input
                        :id="`serial-${index}`"
                        v-model="serial.serial_number"
                        placeholder="Ej. SN-000123"
                        required
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        title="Quitar"
                        :disabled="form.serials.length === 1"
                        @click="removeSerial(index)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
                <InputError
                    :message="form.errors[`serials.${index}.serial_number`]"
                />
            </div>

            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="form.serials.length >= props.pending"
                @click="addSerial"
            >
                <Plus class="mr-1 h-4 w-4" />
                Agregar otro
            </Button>

            <InputError :message="form.errors.serials" />

            <div class="grid gap-2">
                <Label for="serial-notes">Observaciones (opcional)</Label>
                <textarea
                    id="serial-notes"
                    v-model="form.notes"
                    rows="3"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="form.errors.notes" />
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing">
                    Guardar series
                </Button>
                <Link :href="serialsIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </form>
    </div>
</template>
