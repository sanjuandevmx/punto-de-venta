<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as rolesIndex } from '@/routes/roles';
import type { PermissionModule } from '@/types';

defineProps<{
    modules: Record<string, PermissionModule>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Roles y permisos', href: rolesIndex() },
            { title: 'Nuevo rol' },
        ],
    },
});

const permissionKey = (module: string, ability: string): string =>
    `${module}.${ability}`;
</script>

<template>
    <Head title="Nuevo rol" />

    <div class="flex max-w-3xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Nuevo rol"
            description="Crea un rol y asígnale sus permisos iniciales"
        />

        <Form
            v-bind="RoleController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div
                class="grid gap-4 rounded-xl border bg-background p-5 md:grid-cols-2"
            >
                <div class="grid gap-2">
                    <Label for="name">Nombre</Label>
                    <Input id="name" name="name" required />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="slug">Identificador</Label>
                    <Input
                        id="slug"
                        name="slug"
                        required
                        placeholder="ej. supervisor-nocturno"
                    />
                    <InputError :message="errors.slug" />
                </div>

                <div class="grid gap-2 md:col-span-2">
                    <Label for="description">Descripción (opcional)</Label>
                    <Input id="description" name="description" />
                    <InputError :message="errors.description" />
                </div>
            </div>

            <div class="space-y-4 rounded-xl border bg-background p-5">
                <h3 class="font-medium">Permisos</h3>
                <InputError :message="errors.permissions" />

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
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="(label, ability) in module.abilities"
                            :key="ability"
                            class="flex items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                name="permissions[]"
                                :value="permissionKey(moduleKey, ability)"
                            />
                            {{ label }}
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing">Crear rol</Button>
                <Link :href="rolesIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
