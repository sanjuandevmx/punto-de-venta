<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { UploadCloud } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { index as purchasesIndex } from '@/routes/purchases';
import { process as importProcess } from '@/routes/purchases/import';

defineProps<{
    maxXmlBytes: number;
    companyRfc: string | null;
    satVerification: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Compras', href: purchasesIndex() },
            { title: 'Importar factura XML' },
        ],
    },
});

const form = useForm({ xml: null as File | null });
const fileName = ref('');
const dragging = ref(false);

const selectFile = (file: File | null): void => {
    if (!file) {
        return;
    }

    if (!file.name.toLowerCase().endsWith('.xml')) {
        form.setError('xml', 'Solo se permiten archivos XML.');
        return;
    }

    form.xml = file;
    fileName.value = file.name;
    form.clearErrors('xml');
};

const onInput = (event: Event): void => {
    const input = event.target as HTMLInputElement;
    selectFile(input.files?.[0] ?? null);
};

const onDrop = (event: DragEvent): void => {
    dragging.value = false;
    selectFile(event.dataTransfer?.files?.[0] ?? null);
};

const submit = (): void => {
    form.post(importProcess.url(), { forceFormData: true });
};
</script>

<template>
    <Head title="Importar factura XML" />

    <div class="flex max-w-3xl flex-col space-y-6">
        <Heading
            variant="small"
            title="IMPORTAR FACTURA XML"
            description="Carga un CFDI 4.0, revisa los datos extraídos y confirma la compra manualmente"
        />

        <div
            class="rounded-xl border-2 border-dashed p-8 text-center transition-colors"
            :class="dragging ? 'border-primary bg-accent/30' : 'border-muted'"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <UploadCloud class="mx-auto h-10 w-10 text-muted-foreground" />
            <p class="mt-3 font-medium">
                Arrastra y suelta tu archivo XML aquí
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                o selecciona desde tu equipo
            </p>

            <input
                class="mx-auto mt-4 block text-sm"
                type="file"
                accept=".xml,text/xml,application/xml"
                @change="onInput"
            />

            <p v-if="fileName" class="mt-3 text-sm font-medium">
                {{ fileName }}
            </p>
        </div>

        <InputError :message="form.errors.xml" />

        <p class="text-xs text-muted-foreground">
            Límite configurable. Cargar el XML no registra la compra ni modifica
            inventario. Receptor RFC configurado:
            {{ companyRfc ?? 'sin configurar' }}. Estado fiscal ante el SAT: no
            verificado en línea.
        </p>

        <div class="flex gap-4">
            <Button :disabled="!form.xml || form.processing" @click="submit">
                Procesar factura
            </Button>
            <Link :href="purchasesIndex()">
                <Button type="button" variant="ghost">Cancelar</Button>
            </Link>
        </div>
    </div>
</template>
