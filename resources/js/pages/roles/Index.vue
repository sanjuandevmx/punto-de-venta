<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index as rolesIndex } from '@/routes/roles';
import type { PermissionModule, Role } from '@/types';

defineProps<{
    roles: (Role & { permissions: string[] })[];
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

const permissionKey = (module: string, ability: string): string =>
    `${module}.${ability}`;
</script>

<template>
    <Head title="Roles y permisos" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Roles y permisos"
            description="Define a qué módulos puede acceder cada rol"
        />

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
                            {{ role.description }}
                        </p>
                    </div>
                    <span
                        v-if="role.permissions.includes('*')"
                        class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                    >
                        Acceso completo
                    </span>
                </div>

                <div
                    v-if="role.permissions.includes('*')"
                    class="text-sm text-muted-foreground"
                >
                    El rol Administrador siempre tiene todos los permisos.
                </div>

                <Form
                    v-else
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
