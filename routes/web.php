<?php

use App\Enums\PermissionsEnum;
use App\Enums\PortalGroupEnum;
use App\Enums\PortalSectionEnum;
use App\Http\Controllers\AssetLoanController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\StockAdjustmentController;
use App\Enums\RolesEnum;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\TestNotificationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\VehicleHistoryController;
use App\Http\Controllers\WarrantyApprovalController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\FinanceReportController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\IndicatorController;
use App\Http\Controllers\InitialLoadController;
use App\Http\Controllers\InventoryAnalyticsController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PastServiceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ServiceOrderController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SyncConflictController;
use App\Http\Controllers\VoidController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\Auth\PasswordChangeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'login'])->name('login');
    Route::post('login', [LoginController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.post');
    Route::get('auth/microsoft', [MicrosoftAuthController::class, 'redirect'])->name('auth.microsoft.redirect');
    Route::get('portal/auth/microsoft/callback', [MicrosoftAuthController::class, 'callback'])->name('auth.microsoft.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', fn () => redirect(auth()->user()->homePath()))->name('home');

    $can = fn (PermissionsEnum $permission): string => "can:{$permission->value}";

    Route::post('purchases/items', [PurchaseOrderController::class, 'storeItem'])->middleware($can(PermissionsEnum::ManageItems))->name('purchases.items.store');
    Route::middleware($can(PermissionsEnum::ManagePurchaseOrders))->controller(PurchaseOrderController::class)->group(function (): void {
        Route::get('purchases/create', 'create')->name('purchases.create');
        Route::post('purchases', 'store')->name('purchases.store');
        Route::get('purchases/{purchase}/edit', 'edit')->name('purchases.edit');
        Route::put('purchases/{purchase}', 'update')->name('purchases.update');
        Route::post('purchases/{purchase}/cancel', 'cancel')->name('purchases.cancel');
        Route::post('purchases/{purchase}/close', 'close')->name('purchases.close');
    });
    Route::middleware($can(PermissionsEnum::ViewPurchaseOrders))->controller(PurchaseOrderController::class)->group(function (): void {
        Route::get('purchases', 'index')->name('purchases.index');
        Route::get('purchases/{purchase}', 'show')->name('purchases.show');
        Route::get('purchase-invoices/{attachment}', [GoodsReceiptController::class, 'invoice'])->name('purchases.invoice');
    });
    Route::middleware($can(PermissionsEnum::ApprovePurchaseOrders))->controller(PurchaseOrderController::class)->group(function (): void {
        Route::get('approvals', 'approvals')->name('approvals.index');
        Route::post('purchases/{purchase}/approve', 'approve')->name('purchases.approve');
        Route::post('purchases/{purchase}/reject', 'reject')->name('purchases.reject');
    });
    Route::middleware($can(PermissionsEnum::ReceiveGoods))->controller(GoodsReceiptController::class)->group(function (): void {
        Route::get('receipts', 'index')->name('receipts.index');
        Route::get('receipt-labels/{receipt}', [ScanController::class, 'receipt'])->name('receipts.labels');
        Route::get('receipts/{purchase}', 'create')->name('receipts.create');
        Route::post('receipts/{purchase}', 'store')->name('receipts.store');
        Route::delete('receipt-invoices/{attachment}', 'destroyInvoice')->name('receipts.invoice.destroy');
    });
    Route::middleware($can(PermissionsEnum::ViewFinanceReport))->controller(FinanceReportController::class)->group(function (): void {
        Route::get('finance', 'index')->name('finance.index');
    });
    Route::get('rotation', InventoryAnalyticsController::class)->middleware($can(PermissionsEnum::ViewInventoryAnalytics))->name('analytics.index');
    Route::get('inventory', InventoryController::class)->middleware($can(PermissionsEnum::ViewInventory))->name('inventory.index');
    Route::middleware(RoleMiddleware::class.':'.RolesEnum::Admin->value)->controller(StockAdjustmentController::class)->group(function (): void {
        Route::get('inventory/adjust', 'edit')->name('inventory.adjust');
        Route::post('inventory/adjust', 'update')->name('inventory.adjust.update');
    });
    Route::middleware($can(PermissionsEnum::TransferStock))->controller(StockTransferController::class)->group(function (): void {
        Route::get('transfers', 'index')->name('transfers.index');
        Route::get('transfers/create', 'create')->name('transfers.create');
        Route::post('transfers', 'store')->name('transfers.store');
    });
    Route::middleware($can(PermissionsEnum::ManageAssetLoans))->controller(AssetLoanController::class)->group(function (): void {
        Route::get('asset-loans/create', 'create')->name('asset-loans.create');
        Route::post('asset-loans', 'store')->name('asset-loans.store');
        Route::get('asset-loans/{loan}/edit', 'edit')->name('asset-loans.edit');
        Route::put('asset-loans/{loan}', 'update')->name('asset-loans.update');
        Route::post('asset-loans/{loan}/return', 'receive')->name('asset-loans.return');
        Route::put('asset-loans/{loan}/damage', 'damage')->name('asset-loans.damage');
        Route::post('asset-loans/{loan}/notes', 'note')->name('asset-loans.notes');
    });
    Route::middleware($can(PermissionsEnum::ViewAssetLoans))->controller(AssetLoanController::class)->group(function (): void {
        Route::get('asset-loans', 'index')->name('asset-loans.index');
        Route::get('asset-loans/photo/{photo}', 'photo')->name('asset-loans.photo');
        Route::get('asset-loans/{loan}/signature', 'signature')->name('asset-loans.signature');
        Route::get('asset-loans/{loan}', 'show')->name('asset-loans.show');
    });
    Route::middleware($can(PermissionsEnum::ViewMaintenanceCalendar))->controller(MaintenanceController::class)->group(function (): void {
        Route::get('maintenance', 'index')->name('maintenance.index');
        Route::get('maintenance/plans', 'list')->name('maintenance.plans');
        Route::get('maintenance/orders/{order}', 'order')->name('maintenance.orders.show');
    });
    Route::middleware($can(PermissionsEnum::ManageMaintenancePlans))->controller(MaintenanceController::class)->group(function (): void {
        Route::get('maintenance/plans/create', 'create')->name('maintenance.create');
        Route::post('maintenance/plans', 'store')->name('maintenance.store');
        Route::get('maintenance/plans/{plan}/edit', 'edit')->name('maintenance.edit');
        Route::put('maintenance/plans/{plan}', 'update')->name('maintenance.update');
        Route::delete('maintenance/plans/{plan}', 'destroy')->name('maintenance.destroy');
    });
    Route::get('vehicles', [CatalogController::class, 'index'])->middleware($can(PermissionsEnum::ViewVehicles))->name('vehicles.index');
    Route::get('vehicles/{vehicle}/history', VehicleHistoryController::class)->middleware($can(PermissionsEnum::ViewVehicles))->name('vehicles.history');
    Route::resource('vehicles', CatalogController::class)->except(['index', 'show'])
        ->parameters(['vehicles' => 'id'])->middleware($can(PermissionsEnum::ManageVehicles));

    foreach ([PortalSectionEnum::Vehicles, PortalSectionEnum::Items] as $imported) {
        Route::controller(ImportController::class)->prefix("{$imported->value}/import")->name("{$imported->value}.import")
            ->middleware($can($imported === PortalSectionEnum::Vehicles ? PermissionsEnum::ManageVehicles : $imported->permission()))
            ->group(function (): void {
                Route::get('/', 'create');
                Route::post('/', 'store')->name('.store');
                Route::get('template', 'template')->name('.template');
            });
    }

    foreach ([PortalSectionEnum::JobCategories, PortalSectionEnum::JobTypes, PortalSectionEnum::ServicePackages, PortalSectionEnum::EngineTypes, PortalSectionEnum::LoanTypes, PortalSectionEnum::LoanChecklistItems, PortalSectionEnum::Checklists, PortalSectionEnum::Suppliers, PortalSectionEnum::Items, PortalSectionEnum::ItemCategories, PortalSectionEnum::Companies, PortalSectionEnum::Workshops] as $catalog) {
        Route::resource($catalog->value, CatalogController::class)->except('show')
            ->parameters([$catalog->value => 'id'])->middleware($can($catalog->permission()));
    }

    Route::middleware($can(PermissionsEnum::ExecuteServiceOrders))->controller(FieldController::class)->group(function (): void {
        Route::get('field', 'index')->name('field.index');
        Route::get('field/data', 'data')->name('field.data');
        Route::post('field/sync', 'sync')->name('field.sync');
    });
    Route::middleware($can(PermissionsEnum::ReviewSyncConflicts))->controller(SyncConflictController::class)->group(function (): void {
        Route::get('sync-conflicts', 'index')->name('sync-conflicts.index');
        Route::post('sync-conflicts/{operation}/accept', 'accept')->name('sync-conflicts.accept');
        Route::post('sync-conflicts/{operation}/discard', 'discard')->name('sync-conflicts.discard');
    });

    // Antes que service-orders/{order}, para que "past" no se lea como una orden.
    Route::middleware($can(PermissionsEnum::RegisterPastServices))->controller(PastServiceController::class)->group(function (): void {
        Route::get('service-orders/past/create', 'create')->name('service-orders.past.create');
        Route::post('service-orders/past', 'store')->name('service-orders.past.store');
    });
    Route::middleware($can(PermissionsEnum::ViewServiceOrders))->controller(ServiceOrderController::class)->group(function (): void {
        Route::get('service-orders', 'index')->name('service-orders.index');
        Route::get('service-orders/{order}', 'show')->name('service-orders.show');
        Route::get('service-orders/{order}/print', 'report')->name('service-orders.print');
        Route::controller(WarrantyController::class)->group(function () {
            Route::get('service-orders/warranty/{serviceRequest}', 'show')->name('service-orders.warranty');
            Route::post('service-orders/warranty/{serviceRequest}/files', 'store')->name('service-orders.warranty-files');
            Route::get('service-orders/warranty-file/{file}', 'download')->name('service-orders.warranty-file');
            Route::delete('service-orders/warranty-file/{file}', 'destroy')->middleware('can:'.PermissionsEnum::ManageVehicles->value)->name('service-orders.warranty-file.destroy');
        });
        Route::get('service-orders/evidence/{evidence}', 'evidence')->name('service-orders.evidence');
        Route::get('service-orders/signature/{signature}', 'signature')->name('service-orders.signature');
        Route::get('service-orders/invoice/{expense}', 'invoice')->name('service-orders.invoice');
        Route::middleware('can:'.PermissionsEnum::ApproveServiceOrders->value)->group(function (): void {
            Route::post('service-orders/{order}/approve', 'approve')->name('service-orders.approve');
            Route::post('takeover-requests/{takeover}', 'resolveTakeover')->name('service-orders.takeover');
            Route::post('service-orders/{order}/return', 'returnForRework')->name('service-orders.return');
        });
        Route::middleware('can:'.PermissionsEnum::EditServiceOrderItems->value)->group(function (): void {
            Route::put('service-orders/labors/{labor}', 'updateLabor')->name('service-orders.labors.update');
            Route::delete('service-orders/labors/{labor}', 'destroyLabor')->name('service-orders.labors.destroy');
        });
        Route::middleware('can:'.PermissionsEnum::ManageServiceOrders->value)->group(function (): void {
            Route::post('service-orders/{order}/reassign', 'reassign')->name('service-orders.reassign');
            Route::post('service-orders/{order}/mechanics', 'assignMechanics')->name('service-orders.mechanics');
            Route::post('service-orders/{order}/void', 'void')->name('service-orders.void');
            Route::post('service-orders/{order}/return-material', 'returnMaterial')->name('service-orders.return-material');
            Route::put('service-orders/{order}/rescue-amount', 'rescueAmount')->name('service-orders.rescue-amount');
        });
    });

    Route::middleware($can(PermissionsEnum::ApproveExpenses))->controller(ExpenseController::class)->group(function (): void {
        Route::get('expenses', 'index')->name('expenses.index');
        Route::post('expenses/{expense}/approve', 'approve')->name('expenses.approve');
        Route::post('expenses/{expense}/reject', 'reject')->name('expenses.reject');
    });

    Route::middleware($can(PermissionsEnum::ApproveWarrantyWork))->controller(WarrantyApprovalController::class)->group(function (): void {
        Route::get('warranty-approvals', 'index')->name('warranty-approvals.index');
        Route::post('warranty-approvals/{approval}/approve', 'approve')->name('warranty-approvals.approve');
        Route::post('warranty-approvals/{approval}/reject', 'reject')->name('warranty-approvals.reject');
    });


    Route::middleware($can(PermissionsEnum::ViewAlerts))->controller(NotificationController::class)->group(function (): void {
        Route::get('notifications', 'index')->name('notifications.index');
        Route::get('notifications/{message}/open', 'open')->name('notifications.open');
        Route::post('notifications/{message}/handle', 'handle')->name('notifications.handle');
        Route::post('notifications/{message}/read', 'read')->name('notifications.read');
    });

    Route::get('indicators', [IndicatorController::class, 'index'])->middleware(PermissionMiddleware::class.':'.PermissionsEnum::ViewIndicators->value.'|'.PermissionsEnum::ExecuteServiceOrders->value)->name('indicators.index');
    Route::put('indicators/{indicator}', [IndicatorController::class, 'update'])->middleware($can(PermissionsEnum::ManageIndicators))->name('indicators.update');

    Route::middleware($can(PermissionsEnum::ApproveVoids))->controller(VoidController::class)->group(function (): void {
        Route::get('voids', 'index')->name('voids.index');
        Route::get('voids/{void}', 'show')->name('voids.show');
        Route::post('voids/{void}/authorize', 'authorizeVoid')->name('voids.authorize');
        Route::post('voids/{void}/reject', 'reject')->name('voids.reject');
    });

    // Administración y catálogos de solo administrador.
    Route::middleware('can:administer')->group(function (): void {
        Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('activity-log/{log}', [ActivityLogController::class, 'show'])->name('activity-log.show');
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::put('permissions', [PermissionController::class, 'update'])->name('permissions.update');
        Route::get('notification-templates/test', [TestNotificationController::class, 'create'])->name('notification-templates.test');
        Route::post('notification-templates/test', [TestNotificationController::class, 'store'])->name('notification-templates.test.send');

        foreach (['alert-types', 'notification-templates', 'settings', 'roles'] as $resource) {
            Route::controller(AdminController::class)->group(function () use ($resource): void {
                Route::get($resource, 'index')->name("{$resource}.index");
                Route::get("{$resource}/{id}/edit", 'edit')->name("{$resource}.edit");
                Route::put("{$resource}/{id}", 'update')->name("{$resource}.update");
            });
        }

        Route::get('initial-load', [InitialLoadController::class, 'index'])->name('initial-load.index');
        Route::post('initial-load', [InitialLoadController::class, 'store'])->name('initial-load.store');
        Route::get('roles/create', [AdminController::class, 'create'])->name('roles.create');
        Route::post('roles', [AdminController::class, 'store'])->name('roles.store');
        Route::delete('roles/{id}', [AdminController::class, 'destroy'])->name('roles.destroy');
    });

    // Usuarios: el listado y la creación van por permiso; editar y eliminar los decide UserPolicy.
    Route::controller(AdminController::class)->middleware($can(PermissionsEnum::ViewUsers))->group(function () use ($can): void {
        Route::get('users', 'index')->name('users.index');
        Route::get('users/create', 'create')->middleware($can(PermissionsEnum::CreateUsers))->name('users.create');
        Route::post('users', 'store')->middleware($can(PermissionsEnum::CreateUsers))->name('users.store');
        Route::get('users/{id}/edit', 'edit')->name('users.edit');
        Route::put('users/{id}', 'update')->name('users.update');
        Route::delete('users/{id}', 'destroy')->name('users.destroy');
    });

    Route::get('menu/{group}', function (PortalGroupEnum $group) {
        $sections = $group->sectionsFor(auth()->user());
        abort_if($sections->isEmpty(), 403);

        return view('sections.group', ['group' => $group, 'sections' => $sections]);
    })->name('menu.show');

    Route::get('scan', [ScanController::class, 'index'])->middleware('can:'.PermissionsEnum::ScanCodes->value)->name('scan.index');
    Route::post('scan/receive', [ScanController::class, 'receive'])->middleware('can:'.PermissionsEnum::ReceiveGoods->value)->name('scan.receive');
    Route::get('scan/label/{type}/{id}', [ScanController::class, 'label'])->whereNumber('id')->name('scan.label');

    Route::get('sections/{section}', function (PortalSectionEnum $section) {
        abort_if($section->hasOwnScreen(), 404);
        abort_unless($section->isVisibleTo(auth()->user()), 403);

        return view('sections.show', ['section' => $section]);
    })->name('sections.show');
    Route::get('password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('password/change', [PasswordChangeController::class, 'update'])->name('password.update');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
});
