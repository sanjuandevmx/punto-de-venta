<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import WarehouseController from '@/actions/App/Http/Controllers/WarehouseController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as warehousesIndex } from '@/routes/warehouses';

defineProps<{ types: string[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Almacenes', href: warehousesIndex() },
            { title: 'Nuevo almacén' },
        ],
    },
});

const label = (type: string): string =>
    ({ sucursal: 'Sucursal', almacen: 'Almacén' })[type] ?? type;
</script>

<template>
    <Head title="Nuevo almacén" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nuevo almacén"
            description="Registra una sucursal o un almacén para distribuir existencias"
        />

        <Form
            v-bind="WarehouseController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input id="name" name="name" required />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="code">Código</Label>
                <Input
                    id="code"
                    name="code"
                    placeholder="sucursal-norte"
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
                    <option v-for="type in types" :key="type" :value="type">
                        {{ label(type) }}
                    </option>
                </select>
                <InputError :message="errors.type" />
            </div>

            <div class="grid gap-2">
                <Label for="address">Dirección (opcional)</Label>
                <Input id="address" name="address" />
                <InputError :message="errors.address" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="active" value="1" checked />
                Almacén activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing">
                    Crear almacén
                </Button>
                <Link :href="warehousesIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
