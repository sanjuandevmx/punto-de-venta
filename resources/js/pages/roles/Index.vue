<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { create as createRole, index as rolesIndex } from '@/routes/roles';
import type { PermissionModule, Role } from '@/types';

type ManagedRole = Role & {
    permissions: string[];
    users_count: number;
};

defineProps<{
    roles: ManagedRole[];
    modules: Record<string, PermissionModule>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Roles y permisos',
                href: rolesIndex(),
            },
        ],
    },
});

const { can } = usePermissions();

const permissionKey = (module: string, ability: string): string =>
    `${module}.${ability}`;

const isAdmin = (role: ManagedRole): boolean =>
    role.slug === 'admin' || role.permissions.includes('*');

const remove = (role: ManagedRole): void => {
    if (
        confirm(
            `¿Eliminar el rol ${role.name}? Esta acción no se puede deshacer.`,
        )
    ) {
        router.delete(RoleController.destroy.url(role.id));
    }
};
</script>

<template>
    <Head title="Roles y permisos" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between gap-4">
            <Heading
                variant="small"
                title="Roles y permisos"
                description="Administra los roles y define a qué módulos puede acceder cada uno"
            />
            <Link v-if="can('users.create')" :href="createRole()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    Nuevo rol
                </Button>
            </Link>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section
                v-for="role in roles"
                :key="role.id"
                class="rounded-xl border bg-background p-5"
            >
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-medium">{{ role.name }}</h3>
                        <p class="text-sm text-muted-foreground">
                            {{ role.description || 'Sin descripción' }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ role.slug }} ·
                            {{ role.users_count }}
                            {{
                                role.users_count === 1 ? 'usuario' : 'usuarios'
                            }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            v-if="isAdmin(role)"
                            class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                        >
                            Acceso completo
                        </span>
                        <Button
                            v-if="
                                !isAdmin(role) &&
                                role.users_count === 0 &&
                                can('users.update')
                            "
                            type="button"
                            variant="ghost"
                            size="sm"
                            title="Eliminar rol"
                            @click="remove(role)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                <div
                    v-if="role.permissions.includes('*')"
                    class="text-sm text-muted-foreground"
                >
                    El rol Administrador siempre tiene todos los permisos.
                </div>

                <Form
                    v-if="!isAdmin(role) && can('users.update')"
                    v-bind="RoleController.update.form(role.id)"
                    class="grid gap-3 border-b pb-4 md:grid-cols-[1fr_1fr_auto]"
                    v-slot="{ processing }"
                >
                    <div class="grid gap-2">
                        <Label :for="`role-name-${role.id}`">Nombre</Label>
                        <Input
                            :id="`role-name-${role.id}`"
                            name="name"
                            :default-value="role.name"
                            required
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label :for="`role-description-${role.id}`">
                            Descripción
                        </Label>
                        <Input
                            :id="`role-description-${role.id}`"
                            name="description"
                            :default-value="role.description ?? ''"
                        />
                    </div>
                    <div class="flex items-end">
                        <Button type="submit" size="sm" :disabled="processing">
                            Guardar nombre
                        </Button>
                    </div>
                </Form>

                <Form
                    v-if="!isAdmin(role)"
                    v-bind="RoleController.update.form(role.id)"
                    class="space-y-4"
                    v-slot="{ processing }"
                >
                    <div
                        v-for="(module, moduleKey) in modules"
                        :key="moduleKey"
                        class="space-y-2"
                    >
                        <h4
                            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            {{ module.label }}
                        </h4>
                        <label
                            v-for="(label, ability) in module.abilities"
                            :key="ability"
                            class="flex items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                name="permissions[]"
                                :value="permissionKey(moduleKey, ability)"
                                :checked="
                                    role.permissions.includes(
                                        permissionKey(moduleKey, ability),
                                    )
                                "
                            />
                            {{ label }}
                        </label>
                    </div>

                    <Button type="submit" size="sm" :disabled="processing">
                        Guardar permisos
                    </Button>
                </Form>
            </section>
        </div>
    </div>
</template>
