<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { index as auditIndex } from '@/routes/audit';
import type { AuditLogEntry } from '@/types';

defineProps<{
    logs: AuditLogEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Auditoría',
                href: auditIndex(),
            },
        ],
    },
});

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleString('es-ES') : '—';

const humanize = (value: string): string =>
    value
        .replace(/[._]/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
</script>

<template>
    <Head title="Auditoría" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Auditoría"
            description="Últimas 100 operaciones registradas y su usuario responsable"
        />

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Usuario</th>
                        <th class="px-4 py-3 font-medium">Acción</th>
                        <th class="px-4 py-3 font-medium">Módulo</th>
                        <th class="px-4 py-3 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="log in logs"
                        :key="log.id"
                        class="border-b last:border-0"
                    >
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDate(log.created_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">
                                {{ log.user?.name ?? 'Sistema' }}
                            </div>
                            <div v-if="log.user" class="text-muted-foreground">
                                {{ log.user.email }}
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ humanize(log.action) }}</td>
                        <td class="px-4 py-3">{{ humanize(log.module) }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ log.ip_address ?? '—' }}
                        </td>
                    </tr>
                    <tr v-if="logs.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            Todavía no hay operaciones registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
