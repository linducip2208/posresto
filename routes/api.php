<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\MarketplaceWebhookController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentGatewayController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Public branding for Flutter (license-gated, no auth token needed)
    Route::get('/brand', [\App\Http\Controllers\Api\V1\BrandController::class, 'show'])->middleware('throttle:120,1');

    Route::middleware(['auth:api', 'throttle:120,1'])->group(function () {
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('/outlets', [AuthController::class, 'outlets']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/tokens', [AuthController::class, 'tokens']);
        Route::delete('/tokens', [AuthController::class, 'revokeTokens']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
        Route::post('/categories/{category}', [CategoryController::class, 'update']);

        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update']);
        Route::post('/products/barcode', [ProductController::class, 'byBarcode']);
        // Update via POST (multipart PUT mentah tidak terbaca PHP;
        // klien bisa pakai POST ini atau POST + _method=PUT ke rute di atas).
        // Didaftarkan setelah /barcode agar tidak membayangi rute tersebut.
        Route::post('/products/{product}', [ProductController::class, 'update']);

        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::match(['put', 'patch'], '/customers/{customer}', [CustomerController::class, 'update']);
        Route::post('/customers/{customer}', [CustomerController::class, 'update']);

        Route::get('/orders/today', [OrderController::class, 'today']);
        Route::get('/orders/history', [OrderController::class, 'history']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/sync-batch', [OrderController::class, 'syncBatch'])->middleware('throttle:30,1');
        Route::post('/orders/{order}/split', [OrderController::class, 'split'])->middleware('throttle:30,1');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->middleware('throttle:30,1');
        Route::post('/orders/{order}/void', [OrderController::class, 'void'])->middleware('throttle:30,1');

        // POS P2: refund, shift, deposit
        Route::post('/orders/{order}/refund', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'refund'])->middleware('throttle:30,1');
        Route::post('/shifts/open', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'openShift']);
        Route::post('/shifts/{shift}/close', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'closeShift']);
        Route::post('/customers/{customer}/deposits', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'deposit']);

        Route::get('/inventory/forecast', [\App\Http\Controllers\Api\V1\InventoryController::class, 'forecast']);

        // Mobile parity: purchasing & suppliers
        Route::get('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'index']);
        Route::post('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'store']);
        Route::get('/purchase-orders/{purchaseOrder}', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'show']);
        Route::post('/purchase-orders/{purchaseOrder}/receive', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'receive']);
        Route::post('/purchase-orders/{purchaseOrder}/order', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'order']);
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'cancel']);
        Route::get('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'index']);
        Route::post('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'store']);
        Route::get('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'show']);
        Route::match(['put', 'patch'], '/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::post('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::delete('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'destroy']);

        // Mobile parity: inventory operations
        Route::get('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'index']);
        Route::post('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'store']);
        Route::get('/stock-opnames/{stockOpname}', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'show']);
        Route::post('/stock-opnames/{stockOpname}/approve', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'approve']);
        Route::get('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'index']);
        Route::post('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'store']);
        Route::get('/stock-transfers/{stockTransfer}', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'show']);
        Route::post('/stock-transfers/{stockTransfer}/send', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'send']);
        Route::post('/stock-transfers/{stockTransfer}/receive', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'receive']);
        Route::get('/stock-movements', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'movements']);
        Route::get('/raw-materials', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'rawMaterials']);
        Route::get('/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'showRawMaterial']);
        Route::post('/raw-materials', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'storeRawMaterial']);
        Route::match(['put', 'patch'], '/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'updateRawMaterial']);
        Route::post('/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'updateRawMaterial']);

        // Mobile parity: sales extras
        Route::get('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'index']);
        Route::post('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'store']);
        Route::get('/returns/{retur}', [\App\Http\Controllers\Api\V1\ReturController::class, 'show']);
        Route::post('/returns/{retur}/approve', [\App\Http\Controllers\Api\V1\ReturController::class, 'approve']);
        Route::post('/returns/{retur}/reject', [\App\Http\Controllers\Api\V1\ReturController::class, 'reject']);
        Route::get('/held-carts', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'index']);
        Route::post('/held-carts', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'store']);
        Route::post('/held-carts/{heldCart}/resume', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'resume']);
        Route::delete('/held-carts/{heldCart}', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'destroy']);

        // Mobile parity: finance extras & loyalty
        Route::get('/discounts', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'discounts']);
        Route::get('/installments', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'installments']);
        Route::post('/installments/{installment}/pay', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'payInstallment']);
        Route::get('/loyalty/summary', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'summary']);
        Route::get('/loyalty/rewards', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'rewards']);
        Route::post('/loyalty/redeem', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'redeem']);

        // Mobile parity: team & attendance
        Route::get('/users/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'user']);
        Route::get('/users', [\App\Http\Controllers\Api\V1\TeamController::class, 'users']);
        Route::get('/roles', [\App\Http\Controllers\Api\V1\TeamController::class, 'roles']);
        Route::post('/attendances/clock-in', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'clockIn']);
        Route::post('/attendances/clock-out', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'clockOut']);
        Route::get('/attendances/today', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'today']);
        Route::get('/attendances/history', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'history']);

        // Mobile parity: reports (maks 93 hari)
        Route::get('/reports/sales', [\App\Http\Controllers\Api\V1\ReportController::class, 'sales']);
        Route::get('/reports/stock', [\App\Http\Controllers\Api\V1\ReportController::class, 'stock']);
        Route::get('/reports/finance', [\App\Http\Controllers\Api\V1\ReportController::class, 'finance']);
        Route::get('/reports/purchases', [\App\Http\Controllers\Api\V1\ReportController::class, 'purchases']);
        Route::get('/reports/break-even', [\App\Http\Controllers\Api\V1\ReportController::class, 'breakEven']);
        Route::get('/reports/intelligence', [\App\Http\Controllers\Api\V1\ReportController::class, 'intelligence']);

        // Mobile parity: katalog & operasional pelengkap
        Route::get('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'brands']);
        Route::post('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeBrand']);
        Route::get('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showBrand']);
        Route::match(['put', 'patch'], '/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::post('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::get('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'units']);
        Route::post('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeUnit']);
        Route::get('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showUnit']);
        Route::match(['put', 'patch'], '/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::post('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::get('/serials', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'serials']);
        Route::get('/gift-cards', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'giftCards']);
        Route::get('/customer-groups', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'customerGroups']);
        Route::get('/sales-targets', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'salesTargets']);
        Route::get('/deliveries', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'deliveries']);
        Route::post('/deliveries/{delivery}/advance', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'advanceDelivery']);
        Route::get('/marketplace-orders', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'marketplaceOrders']);
        Route::get('/supplier-payables', [\App\Http\Controllers\Api\V1\PayableController::class, 'index']);
        Route::post('/supplier-payables/{supplierPayable}/pay', [\App\Http\Controllers\Api\V1\PayableController::class, 'pay']);
        Route::get('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'expenses']);
        Route::post('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeExpense']);
        Route::get('/shifts', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'shifts']);

        // Payment Gateway
        Route::post('/payment/create', [PaymentGatewayController::class, 'createTransaction']);
        Route::post('/payment/status', [PaymentGatewayController::class, 'checkStatus']);
        Route::get('/payment/presets', [PaymentGatewayController::class, 'presets']);

        // Kompatibilitas aplikasi kasir (kontrak mobile, aditif):
        // daftar meja datar + ubah status + status dapur per order.
        Route::get('/tables', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'tablesFlat']);
        Route::post('/tables/{id}/status', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'setTableStatus']);
        Route::post('/orders/{order}/kitchen-status', [OrderController::class, 'kitchenStatus'])->middleware('throttle:60,1');

        // Resto: menu, meja, dapur, resep (aditif)
        Route::get('/resto/menu', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'menu']);
        Route::get('/resto/modifiers', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'modifiers']);
        Route::get('/resto/tables', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'tables']);
        Route::post('/resto/sessions/open', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'openSession']);
        Route::post('/resto/sessions/{id}/close', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'closeSession']);
        Route::post('/resto/sessions/{id}/transfer', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'transferSession']);
        Route::get('/resto/reservations', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'reservations']);
        Route::get('/resto/kitchen/stations', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'stations']);
        Route::get('/resto/kitchen/tickets', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'tickets']);
        Route::post('/resto/kitchen/tickets/{id}/advance', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'advanceTicket']);
        Route::post('/resto/kitchen/tickets/{id}/recall', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'recallTicket']);
        Route::delete('/resto/order-items/{id}', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'cancelOrderItem']);
        Route::patch('/resto/order-items/{id}', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'updateOrderItemQty']);
        Route::get('/resto/recipes', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'recipes']);
        Route::post('/resto/recipes', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'storeRecipe']);
        // Alias ringan kontrak mobile (aplikasi kasir): lookup + simpan resep per produk.
        Route::get('/recipes', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'recipeLookup']);
        Route::post('/recipes', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'recipeSave']);
        Route::post('/resto/recipes/items', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'storeRecipeItem']);
        Route::post('/resto/recipes/versions/{id}/calculate', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'calculateRecipe']);
        Route::get('/resto/ingredients', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'ingredients']);
        Route::get('/resto/ingredients/batches', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'ingredientBatches']);
        Route::post('/resto/ingredients/batches', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'receiveIngredientBatch']);
        Route::post('/resto/ingredients/transfer', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'transferIngredient']);
        Route::post('/resto/ingredients/waste', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'wasteIngredient']);
        Route::get('/resto/ingredients/movements', [\App\Http\Controllers\Api\V1\RestaurantController::class, 'ingredientMovements']);
    });
});

// Webhooks (no auth - called by payment gateways & marketplaces)
Route::prefix('v1/webhooks')->group(function () {
    Route::post('/{providerCode}', [PaymentGatewayController::class, 'webhook'])->middleware('throttle:30,1');
    Route::post('/marketplace/{platform}', [MarketplaceWebhookController::class, 'handle'])->middleware('throttle:30,1');
});
