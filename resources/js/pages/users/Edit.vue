<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import UserController from '@/actions/App/Http/Controllers/UserController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as usersIndex } from '@/routes/users';
import type { ManagedUser, Role } from '@/types';

const props = defineProps<{
    user: ManagedUser;
    roles: Pick<Role, 'id' | 'name' | 'description'>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Usuarios', href: usersIndex() },
            { title: 'Editar usuario' },
        ],
    },
});
</script>

<template>
    <Head title="Editar usuario" />

    <div class="flex max-w-2xl flex-col space-y-6">
        <Heading
            variant="small"
            title="Editar usuario"
            :description="`Modifica los datos de ${props.user.name}`"
        />

        <Form
            v-bind="UserController.update.form(props.user.id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="props.user.name"
                    required
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="username">Usuario de acceso</Label>
                <Input
                    id="username"
                    name="username"
                    :default-value="props.user.username"
                    required
                    autocomplete="username"
                />
                <InputError :message="errors.username" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico (opcional)</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="props.user.email ?? ''"
                    autocomplete="email"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="role_id">Rol</Label>
                <select
                    id="role_id"
                    name="role_id"
                    required
                    class="h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                >
                    <option
                        v-for="role in props.roles"
                        :key="role.id"
                        :value="role.id"
                        :selected="props.user.role?.id === role.id"
                    >
                        {{ role.name }}
                    </option>
                </select>
                <InputError :message="errors.role_id" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Nueva contraseña (opcional)</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    :checked="props.user.active"
                />
                Cuenta activa
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="processing"
                    >Guardar cambios</Button
                >
                <Link :href="usersIndex()">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </Form>
    </div>
</template>
