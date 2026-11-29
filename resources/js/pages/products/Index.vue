<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, PowerOff } from '@lucide/vue';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    create as createProduct,
    index as productsIndex,
} from '@/routes/products';
import { usePermissions } from '@/composables/usePermissions';
import type { Product } from '@/types';

defineProps<{ products: Product[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Productos', href: productsIndex() }],
    },
});

const { can } = usePermissions();

const deactivate = (product: Product): void => {
    if (confirm(`¿Desactivar el producto ${product.name}?`)) {
        router.delete(ProductController.destroy.url(product.id));
    }
};
</script>

<template>
    <Head title="Productos" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Productos"
                description="Catálogo y existencias en almacén matriz"
            />
            <Link v-if="can('products.create')" :href="createProduct()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nuevo producto
                </Button>
            </Link>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Producto</th>
                        <th class="px-4 py-3 font-medium">SKU</th>
                        <th class="px-4 py-3 font-medium">Código de barras</th>
                        <th class="px-4 py-3 font-medium">Costo</th>
                        <th class="px-4 py-3 font-medium">Precio</th>
                        <th class="px-4 py-3 font-medium">Stock matriz</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in products"
                        :key="product.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ product.name }}</div>
                            <div class="text-muted-foreground">
                                {{ product.unit }}
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ product.sku ?? '—' }}</td>
                        <td class="px-4 py-3">{{ product.barcode ?? '—' }}</td>
                        <td class="px-4 py-3">
                            {{ Number(product.cost).toFixed(2) }}
                        </td>
                        <td class="px-4 py-3">
                            {{ Number(product.price).toFixed(2) }}
                        </td>
                        <td class="px-4 py-3 font-medium">
                            {{ product.stock ?? 0 }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    product.active
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                ]"
                            >
                                {{ product.active ? 'Activo' : 'Desactivado' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Link
                                    v-if="can('products.update')"
                                    :href="
                                        ProductController.edit.url(product.id)
                                    "
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Editar"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </Link>
                                <Button
                                    v-if="
                                        product.active && can('products.update')
                                    "
                                    variant="ghost"
                                    size="sm"
                                    title="Desactivar"
                                    @click="deactivate(product)"
                                >
                                    <PowerOff class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="products.length === 0">
                        <td
                            colspan="8"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay productos registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
