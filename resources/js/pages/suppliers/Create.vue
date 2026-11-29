<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import SupplierController from '@/actions/App/Http/Controllers/SupplierController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as suppliersIndex } from '@/routes/suppliers';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Proveedores', href: suppliersIndex() },
            { title: 'Nuevo proveedor' },
        ],
    },
});
</script>

<template>
    <Head title="Nuevo proveedor" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nuevo proveedor"
            description="Datos de contacto del proveedor"
        />

        <Form
            v-bind="SupplierController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input id="name" name="name" required />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="rfc">RFC</Label>
                <Input id="rfc" name="rfc" />
                <InputError :message="errors.rfc" />
            </div>

            <div class="grid gap-2">
                <Label for="contact_name">Persona de contacto</Label>
                <Input id="contact_name" name="contact_name" />
                <InputError :message="errors.contact_name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input id="email" type="email" name="email" />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Teléfono</Label>
                <Input id="phone" name="phone" />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="address">Dirección</Label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="errors.address" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="active" value="1" checked />
                Proveedor activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing"
                    >Crear proveedor</Button
                >
                <Link :href="suppliersIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
