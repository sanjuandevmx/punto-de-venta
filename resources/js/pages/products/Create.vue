<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as productsIndex } from '@/routes/products';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Productos', href: productsIndex() },
            { title: 'Nuevo producto' },
        ],
    },
});
</script>

<template>
    <Head title="Nuevo producto" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nuevo producto"
            description="Se usará en compras y ventas"
        />

        <Form
            v-bind="ProductController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input id="name" name="name" required />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="sku">SKU (opcional)</Label>
                <Input id="sku" name="sku" />
                <InputError :message="errors.sku" />
            </div>

            <div class="grid gap-2">
                <Label for="barcode">Código de barras (opcional)</Label>
                <Input id="barcode" name="barcode" />
                <InputError :message="errors.barcode" />
            </div>

            <div class="grid gap-2">
                <Label for="unit">Unidad</Label>
                <Input id="unit" name="unit" default-value="pza" required />
                <InputError :message="errors.unit" />
            </div>

            <div class="grid gap-2">
                <Label for="cost">Costo de referencia</Label>
                <Input
                    id="cost"
                    type="number"
                    step="0.01"
                    min="0"
                    name="cost"
                    default-value="0"
                />
                <InputError :message="errors.cost" />
            </div>

            <div class="grid gap-2">
                <Label for="price">Precio de venta</Label>
                <Input
                    id="price"
                    type="number"
                    step="0.01"
                    min="0"
                    name="price"
                    default-value="0"
                />
                <InputError :message="errors.price" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descripción</Label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="errors.description" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="active" value="1" checked />
                Producto activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing"
                    >Crear producto</Button
                >
                <Link :href="productsIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
