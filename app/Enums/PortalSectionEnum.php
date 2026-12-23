<?php

namespace App\Enums;

use App\Models\OdometerReading;
use App\Models\OfflineOperation;
use App\Models\PurchaseOrder;
use App\Models\ServiceOrderExternalExpense;
use App\Models\ServiceOrderVoid;
use App\Models\User;
use App\Models\WarrantyApproval;
use Illuminate\Support\Collection;

/** Opciones del menú del portal: el orden de los casos es el orden en pantalla. */
enum PortalSectionEnum: string
{
    // Tablero, iniciar trabajo, órdenes y escanear.
    case Indicators = 'indicators';
    case Field = 'field';
    case ServiceOrders = 'service-orders';
    case Scan = 'scan';
    // Grupo Flota.
    case Vehicles = 'vehicles';
    case Maintenance = 'maintenance';
    case AssetLoans = 'asset-loans';
    // Grupo Compras.
    case Purchases = 'purchases';
    case Receipts = 'receipts';
    case Inventory = 'inventory';
    case Transfers = 'transfers';
    case Finance = 'finance';
    case InitialLoad = 'initial-load';
    case Analytics = 'analytics';
    // Grupo Decisiones.
    case Approvals = 'approvals';
    case Expenses = 'expenses';
    case OdometerReadings = 'odometer-readings';
    case Voids = 'voids';
    case WarrantyApprovals = 'warranty-approvals';
    case SyncConflicts = 'sync-conflicts';
    // Grupo Catálogos.
    case Suppliers = 'suppliers';
    case Items = 'items';
    case ItemCategories = 'item-categories';
    case Companies = 'companies';
    case Workshops = 'workshops';
    case JobCategories = 'job-categories';
    case ServicePackages = 'service-packages';
    case JobTypes = 'job-types';
    case EngineTypes = 'engine-types';
    case LoanTypes = 'loan-types';
    case Checklists = 'checklists';
    case ActivityLog = 'activity-log';
    case AlertTypes = 'alert-types';
    case NotificationTemplates = 'notification-templates';
    // Grupo Administración.
    case Users = 'users';
    case Roles = 'roles';
    case Permissions = 'permissions';
    case Settings = 'settings';
    case LogViewer = 'log-viewer';
    // Fuera del menú: se abren desde la campana.
    case Notifications = 'notifications';

    public function label(): string
    {
        return match ($this) {
            self::Field => __('Start work'),
            self::SyncConflicts => __('Conflicts'),
            self::Expenses => __('Expenses'),
            self::OdometerReadings => __('Mileage'),
            self::Voids => __('Voids'),
            self::WarrantyApprovals => __('Warranty'),
            self::Approvals => __('Approvals'),
            self::ServiceOrders => __('Orders'),
            self::Scan => __('Scan'),
            self::Purchases => __('Purchases'),
            self::Inventory => __('Inventory'),
            self::Receipts => __('Receipts'),
            self::Transfers => __('Transfers'),
            self::Finance => __('Finance'),
            self::InitialLoad => __('Initial load'),
            self::Analytics => __('Rotation'),
            self::Suppliers => __('Suppliers'),
            self::Items => __('Items'),
            self::ItemCategories => __('Item categories'),
            self::Companies => __('Companies'),
            self::Workshops => __('Workshops'),
            self::JobCategories => __('Job categories'),
            self::ServicePackages => __('Service packages'),
            self::JobTypes => __('Job types'),
            self::EngineTypes => __('Engine types'),
            self::LoanTypes => __('Loan types'),
            self::Checklists => __('Checklists'),
            self::ActivityLog => __('Activity log'),
            self::AlertTypes => __('Alert types'),
            self::NotificationTemplates => __('Notification templates'),
            self::Users => __('Users'),
            self::Roles => __('Roles'),
            self::Permissions => __('Permissions'),
            self::Settings => __('System settings'),
            self::LogViewer => __('System logs'),
            self::Vehicles => __('Vehicles'),
            self::Maintenance => __('Maintenance'),
            self::AssetLoans => __('Loans'),
            self::Indicators => __('Dashboard'),
            self::Notifications => __('Alerts'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Field => 'fa-helmet-safety',
            self::SyncConflicts => 'fa-triangle-exclamation',
            self::Expenses => 'fa-receipt',
            self::OdometerReadings => 'fa-gauge-high',
            self::Voids => 'fa-ban',
            self::WarrantyApprovals => 'fa-shield-halved',
            self::Approvals => 'fa-circle-check',
            self::ServiceOrders => 'fa-screwdriver-wrench',
            self::Scan => 'fa-qrcode',
            self::Purchases => 'fa-cart-shopping',
            self::Inventory => 'fa-boxes-stacked',
            self::Receipts => 'fa-truck-ramp-box',
            self::Transfers => 'fa-right-left',
            self::Finance => 'fa-file-invoice-dollar',
            self::InitialLoad => 'fa-file-import',
            self::Analytics => 'fa-chart-column',
            self::Suppliers => 'fa-handshake',
            self::Items => 'fa-gears',
            self::ItemCategories => 'fa-tags',
            self::Companies => 'fa-building',
            self::Workshops => 'fa-warehouse',
            self::JobCategories => 'fa-layer-group',
            self::ServicePackages => 'fa-boxes-packing',
            self::JobTypes => 'fa-wrench',
            self::EngineTypes => 'fa-gears',
            self::LoanTypes => 'fa-people-carry-box',
            self::Checklists => 'fa-list-check',
            self::ActivityLog => 'fa-clipboard-list',
            self::AlertTypes => 'fa-bell',
            self::NotificationTemplates => 'fa-envelope',
            self::Users => 'fa-users',
            self::Roles => 'fa-user-shield',
            self::Permissions => 'fa-key',
            self::Settings => 'fa-sliders',
            self::LogViewer => 'fa-file-lines',
            self::Vehicles => 'fa-truck',
            self::Maintenance => 'fa-calendar-days',
            self::AssetLoans => 'fa-people-carry-box',
            self::Indicators => 'fa-chart-pie',
            self::Notifications => 'fa-bell',
        };
    }

    public function group(): ?PortalGroupEnum
    {
        return match ($this) {
            self::Approvals, self::Expenses, self::OdometerReadings, self::Voids, self::WarrantyApprovals, self::SyncConflicts => PortalGroupEnum::Decisions,
            self::Purchases, self::Receipts, self::Inventory, self::Transfers, self::Finance, self::Analytics => PortalGroupEnum::Purchasing,
            self::Suppliers, self::Items, self::ItemCategories, self::Companies, self::Workshops, self::JobCategories, self::JobTypes, self::ServicePackages, self::EngineTypes, self::LoanTypes, self::Checklists, self::ActivityLog, self::AlertTypes, self::NotificationTemplates => PortalGroupEnum::Catalogs,
            self::Users, self::Roles, self::Permissions, self::Settings, self::LogViewer, self::InitialLoad => PortalGroupEnum::Administration,
            self::Vehicles, self::Maintenance, self::AssetLoans => PortalGroupEnum::Fleet,
            default => null,
        };
    }

    /** Texto de la tarjeta en la pantalla del grupo. */
    public function description(): string
    {
        return match ($this) {
            self::Approvals => __('Orders waiting for your decision.'),
            self::Expenses => __('External expenses waiting for approval.'),
            self::OdometerReadings => __('Suspicious mileage readings to review.'),
            self::Voids => __('Requests to void a service order.'),
            self::WarrantyApprovals => __('In-house work on equipment under warranty.'),
            self::SyncConflicts => __('Actions made offline that need your decision.'),
            self::Purchases => __('Create and follow purchase orders.'),
            self::Receipts => __('Register the goods that arrive.'),
            self::Inventory => __('Available stock by batch and workshop.'),
            self::Transfers => __('Move stock between workshops.'),
            self::Finance => __('Credit purchases for the month-end cut-off.'),
            self::InitialLoad => __('Load the history from Excel.'),
            self::Analytics => __('How parts move through the workshops.'),
            self::Suppliers => __('Who you buy from.'),
            self::Items => __('Supplies and parts.'),
            self::ItemCategories => __('Part groups and their profit percentage.'),
            self::Companies => __('Owners of vehicles and stock.'),
            self::Workshops => __('Locations and geofence.'),
            self::Vehicles => __('Equipment, meters and warranty.'),
            self::Maintenance => __('Preventive calendar and plans.'),
            self::AssetLoans => __('Equipment lent to third parties.'),
            self::JobCategories => __('Headings that group the job types.'),
            self::ServicePackages => __('Templates that preload jobs and suggest parts.'),
            self::JobTypes => __('Labor rates and estimated times.'),
            self::EngineTypes => __('Engines used by tractor units.'),
            self::LoanTypes => __('Reasons for lending equipment.'),
            self::Checklists => __('Check-in and check-out points.'),
            self::ActivityLog => __('Who changed what, and when.'),
            self::AlertTypes => __('Who is notified and how early.'),
            self::NotificationTemplates => __('Text of the notification emails.'),
            self::Users => __('People who sign in to the system.'),
            self::Roles => __('Groups of permissions.'),
            self::Permissions => __('What each role can do.'),
            self::Settings => __('Limits, currency and general rules.'),
            self::LogViewer => __('Errors and system messages.'),
            default => '',
        };
    }

    /** Cada opción del menú se muestra solo con su permiso. */
    public function permission(): ?PermissionsEnum
    {
        return match ($this) {
            self::Field => PermissionsEnum::ExecuteServiceOrders,
            self::SyncConflicts => PermissionsEnum::ReviewSyncConflicts,
            self::Expenses => PermissionsEnum::ApproveExpenses,
            self::OdometerReadings => PermissionsEnum::ApproveOdometerReadings,
            self::Voids => PermissionsEnum::ApproveVoids,
            self::WarrantyApprovals => PermissionsEnum::ApproveWarrantyWork,
            self::Approvals => PermissionsEnum::ApprovePurchaseOrders,
            self::Purchases => PermissionsEnum::ViewPurchaseOrders,
            self::Receipts => PermissionsEnum::ReceiveGoods,
            self::Inventory => PermissionsEnum::ViewInventory,
            self::Transfers => PermissionsEnum::TransferStock,
            self::Finance => PermissionsEnum::ViewFinanceReport,
            self::Analytics => PermissionsEnum::ViewInventoryAnalytics,
            self::ServiceOrders => PermissionsEnum::ViewServiceOrders,
            self::Scan => PermissionsEnum::ScanCodes,
            self::Vehicles => PermissionsEnum::ViewVehicles,
            self::AssetLoans => PermissionsEnum::ViewAssetLoans,
            self::Maintenance => PermissionsEnum::ViewMaintenanceCalendar,
            self::Indicators => PermissionsEnum::ViewIndicators,
            self::Notifications => PermissionsEnum::ViewAlerts,
            self::Suppliers => PermissionsEnum::ManageSuppliers,
            self::Items, self::ItemCategories => PermissionsEnum::ManageItems,
            self::Companies => PermissionsEnum::ManageCompanies,
            self::Workshops => PermissionsEnum::ManageWorkshops,
            self::JobCategories, self::JobTypes, self::ServicePackages => PermissionsEnum::ManageJobTypes,
            self::EngineTypes => PermissionsEnum::ManageEngineTypes,
            self::LoanTypes => PermissionsEnum::ManageLoanTypes,
            self::Checklists => PermissionsEnum::ManageChecklists,
            self::Users => PermissionsEnum::ViewUsers,
            // Solo para el administrador.
            self::ActivityLog, self::AlertTypes, self::NotificationTemplates, self::Roles, self::Permissions, self::Settings, self::LogViewer, self::InitialLoad => null,
        };
    }

    /** Decisiones pendientes que muestra el menú (se consulta una vez por petición). */
    public function pendingCount(): int
    {
        return once(fn (): int => match ($this) {
            self::Approvals => PurchaseOrder::where('status', PurchaseOrderStatusEnum::PendingApproval)->count(),
            self::Expenses => ServiceOrderExternalExpense::where('status', ExpenseStatusEnum::Pending)->count(),
            self::OdometerReadings => OdometerReading::where('status', OdometerReadingStatusEnum::Suspicious)->count(),
            self::Voids => ServiceOrderVoid::where('status', VoidStatusEnum::Requested)->count(),
            self::WarrantyApprovals => WarrantyApproval::where('status', ApprovalStatusEnum::Pending)->count(),
            self::SyncConflicts => OfflineOperation::where('status', OfflineOperationStatusEnum::Conflict)->whereNull('payload->reading_id')->count(),
            default => 0,
        });
    }

    public function isVisibleTo(User $user): bool
    {
        // El tablero también es del mecánico: muestra solo lo suyo.
        return match (true) {
            $this === self::Indicators => $user->canAny([PermissionsEnum::ViewIndicators->value, PermissionsEnum::ExecuteServiceOrders->value]),
            $this->permission() === null => $user->isAdmin(),
            default => $user->can($this->permission()->value),
        };
    }

    /** Las demás aún muestran la pantalla "En construcción". */
    public function hasOwnScreen(): bool
    {
        return true;
    }

    public function url(): string
    {
        return $this->hasOwnScreen() ? route("{$this->value}.index") : route('sections.show', $this);
    }

    public function isActive(): bool
    {
        return $this->hasOwnScreen() ? request()->routeIs("{$this->value}.*") : url()->current() === $this->url();
    }

    /** @return Collection<int, self> */
    public static function visibleTo(User $user): Collection
    {
        return collect(self::cases())->filter(fn (self $section): bool => $section->isVisibleTo($user))->values();
    }

    /**
     * Opciones del menú: las secciones agrupadas se reemplazan por su grupo.
     *
     * @return Collection<int, self|PortalGroupEnum>
     */
    public static function menuFor(User $user): Collection
    {
        // Las alertas se abren desde la campana de la barra superior.
        return self::visibleTo($user)
            ->reject(fn (self $section): bool => $section === self::Notifications)
            ->map(fn (self $section): self|PortalGroupEnum => $section->group() ?? $section)
            ->unique(fn (self|PortalGroupEnum $entry): string => $entry->value)
            ->values();
    }
}
