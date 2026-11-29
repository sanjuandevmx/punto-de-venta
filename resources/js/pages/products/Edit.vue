<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as productsIndex } from '@/routes/products';
import type { Product } from '@/types';

const props = defineProps<{ product: Product }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Productos', href: productsIndex() },
            { title: 'Editar producto' },
        ],
    },
});
</script>

<template>
    <Head title="Editar producto" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Editar producto"
            :description="`Modifica los datos de ${props.product.name}`"
        />

        <Form
            v-bind="ProductController.update.form(props.product.id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="props.product.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="sku">SKU (opcional)</Label>
                <Input
                    id="sku"
                    name="sku"
                    :default-value="props.product.sku ?? ''"
                />
                <InputError :message="errors.sku" />
            </div>

            <div class="grid gap-2">
                <Label for="barcode">Código de barras (opcional)</Label>
                <Input
                    id="barcode"
                    name="barcode"
                    :default-value="props.product.barcode ?? ''"
                />
                <InputError :message="errors.barcode" />
            </div>

            <div class="grid gap-2">
                <Label for="unit">Unidad</Label>
                <Input
                    id="unit"
                    name="unit"
                    :default-value="props.product.unit"
                    required
                />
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
                    :default-value="Number(props.product.cost)"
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
                    :default-value="Number(props.product.price)"
                />
                <InputError :message="errors.price" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descripción</Label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    :default-value="props.product.description ?? ''"
                    class="flex min-h-9 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                />
                <InputError :message="errors.description" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    :checked="props.product.active"
                />
                Producto activo
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing"
                    >Guardar cambios</Button
                >
                <Link :href="productsIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
