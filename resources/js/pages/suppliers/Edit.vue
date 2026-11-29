<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import SupplierController from '@/actions/App/Http/Controllers/SupplierController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as suppliersIndex } from '@/routes/suppliers';
import type { Supplier } from '@/types';

const props = defineProps<{ supplier: Supplier }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Proveedores', href: suppliersIndex() },
            { title: 'Editar proveedor' },
        ],
    },
});
</script>

<template>
    <Head title="Editar proveedor" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Editar proveedor"
            :description="`Modifica los datos de ${props.supplier.name}`"
        />

        <Form
            v-bind="SupplierController.update.form(props.supplier.id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="props.supplier.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="rfc">RFC</Label>
                <Input
                    id="rfc"
                    name="rfc"
                    :default-value="props.supplier.rfc ?? ''"
                />
                <InputError :message="errors.rfc" />
            </div>

            <div class="grid gap-2">
                <Label for="contact_name">Persona de contacto</Label>
                <Input
                    id="contact_name"
                    name="contact_name"
                    :default-value="props.supplier.contact_name ?? ''"
                />
                <InputError :message="errors.contact_name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="props.supplier.email ?? ''"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Teléfono</Label>
                <Input
                    id="phone"
                    name="phone"
                    :default-value="props.supplier.phone ?? ''"
                />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="address">Dirección</Label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    :default-value="props.supplier.address ?? ''"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="errors.address" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    :checked="props.supplier.active"
                />
                Proveedor activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing"
                    >Guardar cambios</Button
                >
                <Link :href="suppliersIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
