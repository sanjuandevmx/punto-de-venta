<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Power, PowerOff, UserPlus } from '@lucide/vue';
import UserController from '@/actions/App/Http/Controllers/UserController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index as usersIndex, create } from '@/routes/users';
import type { ManagedUser } from '@/types';

defineProps<{
    users: ManagedUser[];
    roles: { id: number; name: string; slug: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Usuarios',
                href: usersIndex(),
            },
        ],
    },
});

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleString('es-ES') : 'Nunca';

const deactivate = (user: ManagedUser): void => {
    if (
        confirm(`¿Desactivar a ${user.name}? Perderá el acceso inmediatamente.`)
    ) {
        router.delete(UserController.destroy.url(user.id));
    }
};

const reactivate = (user: ManagedUser): void => {
    router.patch(UserController.reactivate.url(user.id));
};
</script>

<template>
    <Head title="Usuarios" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Usuarios"
                description="Gestiona las cuentas y los roles del sistema"
            />
            <Link :href="create()">
                <Button>
                    <UserPlus class="mr-2 h-4 w-4" />
                    Nuevo usuario
                </Button>
            </Link>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-background">
            <table class="w-full text-sm">
                <thead
                    class="border-b bg-muted/40 text-left text-muted-foreground"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Usuario</th>
                        <th class="px-4 py-3 font-medium">Rol</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 font-medium">Último ingreso</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users"
                        :key="user.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ user.name }}</div>
                            <div class="text-muted-foreground">
                                {{ user.username }}
                                <span v-if="user.email">
                                    · {{ user.email }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            {{ user.role?.name ?? 'Sin rol' }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-medium',
                                    user.active
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                        : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                ]"
                            >
                                {{ user.active ? 'Activo' : 'Desactivado' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ formatDate(user.last_login_at) }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Link :href="UserController.edit.url(user.id)">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Editar"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </Link>
                                <Button
                                    v-if="user.active"
                                    variant="ghost"
                                    size="sm"
                                    title="Desactivar"
                                    @click="deactivate(user)"
                                >
                                    <PowerOff class="h-4 w-4" />
                                </Button>
                                <Button
                                    v-else
                                    variant="ghost"
                                    size="sm"
                                    title="Reactivar"
                                    @click="reactivate(user)"
                                >
                                    <Power class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No hay usuarios registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
