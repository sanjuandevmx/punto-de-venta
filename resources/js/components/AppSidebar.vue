<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BarChart3,
    Barcode,
    BookOpen,
    Building2,
    ClipboardList,
    CreditCard,
    FilePlus2,
    FolderGit2,
    LayoutGrid,
    Package,
    ScrollText,
    ShieldCheck,
    ShoppingCart,
    Truck,
    UsersRound,
    Warehouse,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import { index as auditIndex } from '@/routes/audit';
import { dashboard } from '@/routes';
import { index as inventoryIndex } from '@/routes/inventory';
import { index as serialsIndex } from '@/routes/inventory/serials';
import {
    create as createPreOrder,
    index as preOrdersIndex,
} from '@/routes/pre-orders';
import { index as priceHistoryIndex } from '@/routes/price-history';
import { index as productsIndex } from '@/routes/products';
import { index as purchasesIndex } from '@/routes/purchases';
import { index as reportsIndex } from '@/routes/reports';
import { index as rolesIndex } from '@/routes/roles';
import { index as salesIndex, create as salesCreate } from '@/routes/sales';
import { index as suppliersIndex } from '@/routes/suppliers';
import { index as usersIndex } from '@/routes/users';
import { index as warehousesIndex } from '@/routes/warehouses';
import type { NavItem } from '@/types';

const { can } = usePermissions();

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    if (can('purchases.view')) {
        items.push(
            {
                title: 'Compras',
                href: purchasesIndex(),
                icon: ShoppingCart,
            },
            {
                title: 'Proveedores',
                href: suppliersIndex(),
                icon: Truck,
            },
        );
    }

    if (can('products.view')) {
        items.push({
            title: 'Productos',
            href: productsIndex(),
            icon: Package,
        });
    }

    if (can('sales.view')) {
        items.push({
            title: 'Ventas',
            href: salesIndex(),
            icon: CreditCard,
        });
    }

    if (can('sales.create')) {
        items.push({
            title: 'Punto de venta',
            href: salesCreate(),
            icon: ShoppingCart,
        });
    }

    if (can('preorders.view')) {
        items.push({
            title: can('preorders.process')
                ? 'Pre-Órdenes Pendientes'
                : 'Mis Pre-Órdenes',
            href: preOrdersIndex(),
            icon: ClipboardList,
        });
    }

    if (can('preorders.create')) {
        items.push({
            title: 'Nueva Pre-Orden',
            href: createPreOrder(),
            icon: FilePlus2,
        });
    }

    if (can('inventory.view')) {
        items.push(
            {
                title: 'Inventario',
                href: inventoryIndex(),
                icon: Warehouse,
            },
            {
                title: 'Almacenes',
                href: warehousesIndex(),
                icon: Building2,
            },
            {
                title: 'Trazabilidad',
                href: serialsIndex(),
                icon: Barcode,
            },
        );
    }

    if (can('prices.view')) {
        items.push({
            title: 'HISTÓRICO DE PRECIOS',
            href: priceHistoryIndex(),
            icon: BarChart3,
        });
    }

    if (can('reports.view')) {
        items.push({
            title: 'Reportes',
            href: reportsIndex(),
            icon: BarChart3,
        });
    }

    if (can('users.view')) {
        items.push(
            {
                title: 'Usuarios',
                href: usersIndex(),
                icon: UsersRound,
            },
            {
                title: 'Roles y permisos',
                href: rolesIndex(),
                icon: ShieldCheck,
            },
            {
                title: 'Auditoría',
                href: auditIndex(),
                icon: ScrollText,
            },
        );
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
