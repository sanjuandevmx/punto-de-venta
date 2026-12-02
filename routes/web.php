<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CfdiPurchaseImportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PreOrderController;
use App\Http\Controllers\PriceHistoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')
        ->name('dashboard')
        ->middleware('can:dashboard.view');

    Route::get('users', [UserController::class, 'index'])
        ->name('users.index')
        ->middleware('can:users.view');

    Route::get('users/create', [UserController::class, 'create'])
        ->name('users.create')
        ->middleware('can:users.create');

    Route::post('users', [UserController::class, 'store'])
        ->name('users.store')
        ->middleware('can:users.create');

    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->name('users.edit')
        ->middleware('can:users.update');

    Route::patch('users/{user}', [UserController::class, 'update'])
        ->name('users.update')
        ->middleware('can:users.update');

    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->name('users.destroy')
        ->middleware('can:users.deactivate');

    Route::patch('users/{user}/reactivate', [UserController::class, 'reactivate'])
        ->name('users.reactivate')
        ->middleware('can:users.reactivate');

    Route::get('suppliers', [SupplierController::class, 'index'])
        ->name('suppliers.index')
        ->middleware('can:purchases.view');

    Route::get('suppliers/create', [SupplierController::class, 'create'])
        ->name('suppliers.create')
        ->middleware('can:purchases.create');

    Route::post('suppliers', [SupplierController::class, 'store'])
        ->name('suppliers.store')
        ->middleware('can:purchases.create');

    Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
        ->name('suppliers.edit')
        ->middleware('can:purchases.update');

    Route::patch('suppliers/{supplier}', [SupplierController::class, 'update'])
        ->name('suppliers.update')
        ->middleware('can:purchases.update');

    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])
        ->name('suppliers.destroy')
        ->middleware('can:purchases.update');

    Route::get('products', [ProductController::class, 'index'])
        ->name('products.index')
        ->middleware('can:products.view');

    Route::get('products/search', [ProductController::class, 'search'])
        ->name('products.search')
        ->middleware('can:purchases.create');

    Route::post('products/quick', [ProductController::class, 'quickStore'])
        ->name('products.quick')
        ->middleware('can:products.create');

    Route::get('products/create', [ProductController::class, 'create'])
        ->name('products.create')
        ->middleware('can:products.create');

    Route::post('products', [ProductController::class, 'store'])
        ->name('products.store')
        ->middleware('can:products.create');

    Route::get('products/{product}/edit', [ProductController::class, 'edit'])
        ->name('products.edit')
        ->middleware('can:products.update');

    Route::patch('products/{product}', [ProductController::class, 'update'])
        ->name('products.update')
        ->middleware('can:products.update');

    Route::delete('products/{product}', [ProductController::class, 'destroy'])
        ->name('products.destroy')
        ->middleware('can:products.update');

    Route::get('purchases', [PurchaseController::class, 'index'])
        ->name('purchases.index')
        ->middleware('can:purchases.view');

    Route::get('purchases/create', [PurchaseController::class, 'create'])
        ->name('purchases.create')
        ->middleware('can:purchases.create');

    Route::get('purchases/import-xml', [CfdiPurchaseImportController::class, 'create'])
        ->name('purchases.import')
        ->middleware('can:purchases.import');

    Route::post('purchases/import-xml', [CfdiPurchaseImportController::class, 'process'])
        ->name('purchases.import.process')
        ->middleware('can:purchases.import');

    Route::get('purchases/import-xml/{draft}', [CfdiPurchaseImportController::class, 'review'])
        ->name('purchases.import.review')
        ->middleware('can:purchases.import');

    Route::patch('purchases/import-xml/{draft}', [CfdiPurchaseImportController::class, 'update'])
        ->name('purchases.import.update')
        ->middleware('can:purchases.import');

    Route::post('purchases/import-xml/{draft}/confirm', [CfdiPurchaseImportController::class, 'confirm'])
        ->name('purchases.import.confirm')
        ->middleware('can:purchases.create');

    Route::delete('purchases/import-xml/{draft}', [CfdiPurchaseImportController::class, 'cancel'])
        ->name('purchases.import.cancel')
        ->middleware('can:purchases.import');

    Route::post('purchases', [PurchaseController::class, 'store'])
        ->name('purchases.store')
        ->middleware('can:purchases.create');

    Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])
        ->name('purchases.cancel')
        ->middleware('can:purchases.update');

    Route::get('purchases/{purchase}/ticket', [PurchaseController::class, 'ticket'])
        ->name('purchases.ticket')
        ->middleware('can:purchases.view');

    Route::get('pre-orders/products/search', [ProductController::class, 'searchForPreOrder'])
        ->name('pre-orders.products.search')
        ->middleware('can:preorders.create');

    Route::get('pre-orders/find', [PreOrderController::class, 'find'])
        ->name('pre-orders.find')
        ->middleware('can:preorders.view');

    Route::get('pre-orders', [PreOrderController::class, 'index'])
        ->name('pre-orders.index')
        ->middleware('can:preorders.view');

    Route::get('pre-orders/create', [PreOrderController::class, 'create'])
        ->name('pre-orders.create')
        ->middleware('can:preorders.create');

    Route::post('pre-orders', [PreOrderController::class, 'store'])
        ->name('pre-orders.store')
        ->middleware('can:preorders.create');

    Route::get('pre-orders/{preOrder}/receipt', [PreOrderController::class, 'receipt'])
        ->name('pre-orders.receipt')
        ->middleware('can:preorders.view');

    Route::get('pre-orders/{preOrder}/process', [PreOrderController::class, 'processForm'])
        ->name('pre-orders.process')
        ->middleware('can:preorders.process');

    Route::post('pre-orders/{preOrder}/complete', [PreOrderController::class, 'complete'])
        ->name('pre-orders.complete')
        ->middleware('can:preorders.process');

    Route::get('pre-orders/{preOrder}/confirmation', [PreOrderController::class, 'confirmation'])
        ->name('pre-orders.confirmation')
        ->middleware('can:preorders.view');

    Route::post('pre-orders/{preOrder}/cancel', [PreOrderController::class, 'cancel'])
        ->name('pre-orders.cancel')
        ->middleware('can:preorders.cancel');

    Route::get('pre-orders/{preOrder}', [PreOrderController::class, 'show'])
        ->name('pre-orders.show')
        ->middleware('can:preorders.view');

    Route::get('sales', [SaleController::class, 'index'])
        ->name('sales.index')
        ->middleware('can:sales.view');

    Route::get('sales/create', [SaleController::class, 'create'])
        ->name('sales.create')
        ->middleware('can:sales.create');

    Route::post('sales', [SaleController::class, 'store'])
        ->name('sales.store')
        ->middleware('can:sales.create');

    Route::get('sales/products/search', [ProductController::class, 'searchForSale'])
        ->name('sales.products.search')
        ->middleware('can:sales.create');

    Route::get('sales/{sale}/ticket', [SaleController::class, 'ticket'])
        ->name('sales.ticket')
        ->middleware('can:sales.view');

    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])
        ->name('sales.cancel')
        ->middleware('can:sales.cancel');

    Route::get('sales/{sale}/returns/create', [SaleController::class, 'createReturn'])
        ->name('sales.returns.create')
        ->middleware('can:sales.return');

    Route::post('sales/{sale}/returns', [SaleController::class, 'storeReturn'])
        ->name('sales.returns.store')
        ->middleware('can:sales.return');

    Route::get('reports', [ReportController::class, 'index'])
        ->name('reports.index')
        ->middleware('can:reports.view');

    Route::get('reports/print', [ReportController::class, 'print'])
        ->name('reports.print')
        ->middleware('can:reports.view');

    Route::get('inventory', [InventoryController::class, 'index'])
        ->name('inventory.index')
        ->middleware('can:inventory.view');

    Route::get('inventory/serials', [InventoryController::class, 'serials'])
        ->name('inventory.serials.index')
        ->middleware('can:inventory.view');

    Route::get('inventory/serials/create', [InventoryController::class, 'createSerial'])
        ->name('inventory.serials.create')
        ->middleware('can:inventory.update');

    Route::post('inventory/serials', [InventoryController::class, 'storeSerials'])
        ->name('inventory.serials.store')
        ->middleware('can:inventory.update');

    Route::get('inventory/transfers/create', [InventoryController::class, 'createTransfer'])
        ->name('inventory.transfers.create')
        ->middleware('can:inventory.create');

    Route::post('inventory/transfers', [InventoryController::class, 'storeTransfer'])
        ->name('inventory.transfers.store')
        ->middleware('can:inventory.create');

    Route::get('warehouses', [WarehouseController::class, 'index'])
        ->name('warehouses.index')
        ->middleware('can:inventory.view');

    Route::get('warehouses/create', [WarehouseController::class, 'create'])
        ->name('warehouses.create')
        ->middleware('can:inventory.create');

    Route::post('warehouses', [WarehouseController::class, 'store'])
        ->name('warehouses.store')
        ->middleware('can:inventory.create');

    Route::get('warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])
        ->name('warehouses.edit')
        ->middleware('can:inventory.update');

    Route::patch('warehouses/{warehouse}', [WarehouseController::class, 'update'])
        ->name('warehouses.update')
        ->middleware('can:inventory.update');

    Route::delete('warehouses/{warehouse}', [WarehouseController::class, 'destroy'])
        ->name('warehouses.destroy')
        ->middleware('can:inventory.update');

    Route::get('roles', [RoleController::class, 'index'])
        ->name('roles.index')
        ->middleware('can:users.view');

    Route::get('roles/create', [RoleController::class, 'create'])
        ->name('roles.create')
        ->middleware('can:users.create');

    Route::post('roles', [RoleController::class, 'store'])
        ->name('roles.store')
        ->middleware('can:users.create');

    Route::patch('roles/{role}', [RoleController::class, 'update'])
        ->name('roles.update')
        ->middleware('can:users.update');

    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->name('roles.destroy')
        ->middleware('can:users.update');

    Route::get('price-history', [PriceHistoryController::class, 'index'])
        ->name('price-history.index')
        ->middleware('can:prices.view');

    Route::get('price-history/increments', [PriceHistoryController::class, 'increments'])
        ->name('price-history.increments')
        ->middleware('can:prices.view');

    Route::get('price-history/export/{type}', [PriceHistoryController::class, 'export'])
        ->name('price-history.export')
        ->middleware('can:prices.export');

    Route::post('price-history/alerts/{priceAlert}/acknowledge', [PriceHistoryController::class, 'acknowledgeAlert'])
        ->name('price-history.alerts.acknowledge')
        ->middleware('can:prices.view');

    Route::patch('price-history/alert-settings', [PriceHistoryController::class, 'updateAlertSettings'])
        ->name('price-history.alert-settings')
        ->middleware('can:prices.configure');

    Route::get('audit', [AuditLogController::class, 'index'])
        ->name('audit.index')
        ->middleware('can:users.view');
});

require __DIR__.'/settings.php';
