<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import WarehouseController from '@/actions/App/Http/Controllers/WarehouseController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as warehousesIndex } from '@/routes/warehouses';
import type { Warehouse } from '@/types';

const props = defineProps<{
    warehouse: Warehouse;
    types: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Almacenes', href: warehousesIndex() },
            { title: 'Editar almacén' },
        ],
    },
});

const label = (type: string): string =>
    ({ sucursal: 'Sucursal', almacen: 'Almacén' })[type] ?? type;
</script>

<template>
    <Head title="Editar almacén" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Editar almacén"
            :description="`Modifica los datos de ${props.warehouse.name}`"
        />

        <Form
            v-bind="WarehouseController.update.form(props.warehouse.id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="props.warehouse.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="code">Código</Label>
                <Input
                    id="code"
                    name="code"
                    :default-value="props.warehouse.code"
                    required
                />
                <InputError :message="errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="type">Tipo</Label>
                <select
                    id="type"
                    name="type"
                    required
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option
                        v-for="type in types"
                        :key="type"
                        :value="type"
                        :selected="type === props.warehouse.type"
                    >
                        {{ label(type) }}
                    </option>
                </select>
                <InputError :message="errors.type" />
            </div>

            <div class="grid gap-2">
                <Label for="address">Dirección (opcional)</Label>
                <Input
                    id="address"
                    name="address"
                    :default-value="props.warehouse.address ?? ''"
                />
                <InputError :message="errors.address" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    :checked="props.warehouse.active"
                />
                Almacén activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing">
                    Guardar cambios
                </Button>
                <Link :href="warehousesIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
