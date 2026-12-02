<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Main warehouse
    |--------------------------------------------------------------------------
    |
    | Purchases automatically increase stock in this warehouse.
    |
    */

    'warehouse' => 'matriz',

    /*
    |--------------------------------------------------------------------------
    | Available tax rates (percent)
    |--------------------------------------------------------------------------
    */

    'tax_rates' => [0, 8, 16],

    /*
    |--------------------------------------------------------------------------
    | Product search
    |--------------------------------------------------------------------------
    |
    | Fields used by the purchase form search. Add more entries here (field =>
    | label) to make them searchable and visible in the results; no UI changes
    | are needed for simple text columns.
    |
    */

    'product_search_fields' => [
        'name' => 'Nombre',
        'sku' => 'SKU',
        'barcode' => 'Código de barras',
        'description' => 'Descripción',
        'unit' => 'Unidad',
    ],

    'product_search_limit' => 20,

    /*
    |--------------------------------------------------------------------------
    | Payment methods
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Pre-orders
    |--------------------------------------------------------------------------
    */

    'company_rfc' => env('COMPANY_RFC'),

    'currency' => 'MXN',

    'price_increase_alert_percent' => 10,

    'preorder_expiration_minutes' => 1440,

    'preorder_folio_prefix' => 'PO',

    'payment_methods' => [
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
    ],
];
