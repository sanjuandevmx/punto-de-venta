<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default role
    |--------------------------------------------------------------------------
    |
    | Role assigned to users created through the public registration form.
    |
    */

    'default_role' => 'cajero',

    /*
    |--------------------------------------------------------------------------
    | Modules and abilities
    |--------------------------------------------------------------------------
    |
    | Every ability declared here is registered as a Gate ability. Permissions
    | are always checked on the backend, even when the UI hides the option.
    |
    */

    'modules' => [
        'dashboard' => [
            'label' => 'Panel',
            'abilities' => [
                'view' => 'Ver panel',
            ],
        ],
        'users' => [
            'label' => 'Usuarios y roles',
            'abilities' => [
                'view' => 'Ver usuarios',
                'create' => 'Crear usuarios',
                'update' => 'Editar usuarios',
                'deactivate' => 'Desactivar usuarios',
                'reactivate' => 'Reactivar usuarios',
            ],
        ],
        'products' => [
            'label' => 'Productos',
            'abilities' => [
                'view' => 'Consultar productos',
                'create' => 'Crear productos',
                'update' => 'Editar productos',
            ],
        ],
        'purchases' => [
            'label' => 'Compras',
            'abilities' => [
                'view' => 'Ver compras',
                'create' => 'Registrar compras',
                'import' => 'Importar facturas XML',
                'update' => 'Editar compras',
            ],
        ],
        'inventory' => [
            'label' => 'Inventario',
            'abilities' => [
                'view' => 'Ver inventario',
                'create' => 'Agregar inventario',
                'update' => 'Editar inventario',
                'move' => 'Realizar movimientos',
            ],
        ],
        'preorders' => [
            'label' => 'Pre-órdenes',
            'abilities' => [
                'view' => 'Consultar pre-órdenes',
                'create' => 'Crear pre-órdenes',
                'process' => 'Procesar pre-órdenes',
                'cancel' => 'Cancelar pre-órdenes',
            ],
        ],
        'prices' => [
            'label' => 'Histórico de precios',
            'abilities' => [
                'view' => 'Consultar histórico de precios',
                'export' => 'Exportar histórico de precios',
                'configure' => 'Configurar alertas de precios',
            ],
        ],
        'sales' => [
            'label' => 'Ventas',
            'abilities' => [
                'view' => 'Ver ventas',
                'create' => 'Registrar ventas',
                'cancel' => 'Cancelar ventas',
                'return' => 'Registrar devoluciones',
            ],
        ],
        'reports' => [
            'label' => 'Reportes',
            'abilities' => [
                'view' => 'Ver reportes',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Initial roles
    |--------------------------------------------------------------------------
    |
    | "admin" keeps a wildcard permission and cannot be edited from the role
    | matrix so the system always has a full-access role.
    |
    */

    'roles' => [
        'admin' => [
            'label' => 'Administrador',
            'description' => 'Acceso completo al sistema',
            'permissions' => ['*'],
        ],
        'gerente' => [
            'label' => 'Gerente',
            'description' => 'Compras, inventario, ventas y reportes',
            'permissions' => [
                'dashboard.view',
                'products.view',
                'products.create',
                'products.update',
                'purchases.*',
                'inventory.*',
                'sales.*',
                'preorders.*',
                'prices.*',
                'reports.*',
            ],
        ],
        'encargado-ventas' => [
            'label' => 'Encargado de ventas',
            'description' => 'Valida y formaliza pre-órdenes de venta',
            'permissions' => [
                'dashboard.view',
                'products.view',
                'sales.*',
                'preorders.view',
                'preorders.process',
                'preorders.cancel',
            ],
        ],
        'almacen' => [
            'label' => 'Encargado de almacén',
            'description' => 'Compras, inventario y movimientos',
            'permissions' => [
                'dashboard.view',
                'products.view',
                'products.create',
                'products.update',
                'purchases.*',
                'inventory.*',
                'prices.view',
                'prices.export',
            ],
        ],
        'cajero' => [
            'label' => 'Cajero',
            'description' => 'Ventas y consulta de productos',
            'permissions' => [
                'dashboard.view',
                'products.view',
                'sales.*',
                'preorders.view',
                'preorders.create',
            ],
        ],
        'supervisor' => [
            'label' => 'Supervisor',
            'description' => 'Consulta de ventas, inventario y reportes',
            'permissions' => [
                'dashboard.view',
                'products.view',
                'sales.view',
                'inventory.view',
                'reports.view',
            ],
        ],
    ],

];
