<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BoxController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CharacteristicController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CrmOrderController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RequestController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Middleware\OptionalAuth;
use Illuminate\Support\Facades\Route;

/*
| Все маршруты доступны по префиксу /api (например GET /api/warehouses).
| Списки отвечают { items, total, page, limit, pages } и принимают page, limit, search, sort, order.
*/

Route::pattern('id', '[0-9]+');
Route::pattern('productId', '[0-9]+');

// CRUD: GET /x, GET /x/{id}, POST /x, PUT /x/{id}, DELETE /x/{id}
$crud = function (string $uri, string $controller) {
    Route::get($uri, [$controller, 'index']);
    Route::post($uri, [$controller, 'store']);
    Route::get("$uri/{id}", [$controller, 'show']);
    Route::put("$uri/{id}", [$controller, 'update']);
    Route::delete("$uri/{id}", [$controller, 'destroy']);
};

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(OptionalAuth::class)->group(function () use ($crud) {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Профиль и настройки
    Route::get('/me', [ProfileController::class, 'me']);
    Route::put('/me', [ProfileController::class, 'update']);
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/telegram/check', [SettingsController::class, 'checkTelegram']);
    Route::get('/label-template', [SettingsController::class, 'labelTemplate']);
    Route::put('/label-template', [SettingsController::class, 'updateLabelTemplate']);
    Route::get('/stage-options', [SettingsController::class, 'stageOptions']);

    Route::get('/dashboard', DashboardController::class);

    // Настройки: склады, компании, услуги, товары
    $crud('/warehouses', WarehouseController::class);
    Route::put('/companies/{id}/main', [CompanyController::class, 'setMain']);
    $crud('/companies', CompanyController::class);
    $crud('/services', ServiceController::class);
    Route::post('/products/{id}/quantity', [ProductController::class, 'addQuantity']);
    $crud('/products', ProductController::class);

    // Коробки и каталог
    Route::get('/boxes', [BoxController::class, 'index']);
    Route::post('/boxes', [BoxController::class, 'store']);
    Route::post('/boxes/generate', [BoxController::class, 'generate']);
    Route::get('/boxes/by-number/{number}', [BoxController::class, 'findByNumber'])->where('number', '.*');
    Route::get('/boxes/{id}', [BoxController::class, 'show']);
    Route::put('/boxes/{id}', [BoxController::class, 'update']);
    Route::delete('/boxes/{id}', [BoxController::class, 'destroy']);
    Route::get('/catalog/{barcode}', [BoxController::class, 'catalog']);

    // Уведомления и календарь
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'toggleRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::get('/events/{id}', [EventController::class, 'show']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // Склад
    Route::get('/stock', [StockController::class, 'index']);
    Route::post('/stock/transfer', [StockController::class, 'transfer']);
    Route::post('/stock/accept', [StockController::class, 'accept']);

    // Клиенты
    Route::get('/clients/messages', [ClientController::class, 'messages']);
    Route::post('/clients/messages', [ClientController::class, 'sendMessage']);
    Route::put('/clients/{id}/partners', [ClientController::class, 'setPartners']);
    Route::put('/clients/{id}/password', [ClientController::class, 'changePassword']);
    Route::put('/clients/{id}/integrations', [ClientController::class, 'saveIntegrations']);
    Route::get('/clients/{id}/products', [ClientController::class, 'products']);
    Route::post('/clients/{id}/products', [ClientController::class, 'createProduct']);
    Route::put('/clients/{id}/products/bulk', [ClientController::class, 'bulkUpdateProducts']);
    Route::post('/clients/{id}/products/sync', [ClientController::class, 'syncProducts']);
    Route::get('/clients/{id}/link-products', [ClientController::class, 'linkProducts']);
    Route::post('/clients/{id}/link-products/auto', [ClientController::class, 'autoLink']);
    Route::put('/link-products/{productId}', [ClientController::class, 'toggleLink']);
    Route::get('/clients/{id}/documents', [DocumentController::class, 'byClient']);
    $crud('/clients', ClientController::class);
    $crud('/characteristics', CharacteristicController::class);
    $crud('/categories', CategoryController::class);

    // Центр заявок
    Route::get('/requests', [RequestController::class, 'requests']);
    Route::post('/requests', [RequestController::class, 'createRequest']);
    Route::delete('/requests/{id}', [RequestController::class, 'destroyRequest']);
    Route::get('/request-warehouses', [RequestController::class, 'warehouses']);
    Route::put('/request-warehouses', [RequestController::class, 'saveWarehouses']);
    Route::post('/request-warehouses', [RequestController::class, 'createWarehouse']);
    Route::put('/request-types/{id}/settings', [RequestController::class, 'saveSettings']);
    Route::put('/request-types/{id}/fields', [RequestController::class, 'saveFields']);
    Route::put('/request-types/{id}/stages', [RequestController::class, 'saveStages']);
    $crud('/request-types', RequestController::class);

    // Документы
    Route::get('/documents/clients', [DocumentController::class, 'clients']);
    Route::put('/documents/{id}/paid', [DocumentController::class, 'togglePaid']);
    $crud('/documents', DocumentController::class);

    // Сотрудники, CRM, DBS
    Route::get('/employees/names', [EmployeeController::class, 'names']);
    $crud('/employees', EmployeeController::class);
    $crud('/crm-orders', CrmOrderController::class);
    Route::get('/deliveries/stats', [DeliveryController::class, 'stats']);
    $crud('/deliveries', DeliveryController::class);
});
