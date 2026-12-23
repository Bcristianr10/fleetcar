<?php

namespace Database\Seeders;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = array_map(
            fn (PermissionsEnum $permission) => Permission::findOrCreate($permission->value),
            PermissionsEnum::cases(),
        );

        Role::findOrCreate(RolesEnum::Admin->value)->syncPermissions($permissions);
        Role::findOrCreate(RolesEnum::Office->value)->givePermissionTo([
            PermissionsEnum::ViewMaintenanceCalendar->value,
            PermissionsEnum::ManageMaintenancePlans->value,
            PermissionsEnum::ViewAssetLoans->value,
            PermissionsEnum::ManageAssetLoans->value,
            PermissionsEnum::RegisterPastServices->value,
            PermissionsEnum::ViewFinanceReport->value,
            PermissionsEnum::ViewInventoryAnalytics->value,
            PermissionsEnum::ReviewSyncConflicts->value,
            PermissionsEnum::ManageServiceOrders->value,
            PermissionsEnum::ManageSuppliers->value,
            PermissionsEnum::ManageItems->value,
            PermissionsEnum::ManageCompanies->value,
            PermissionsEnum::ManageWorkshops->value,
            PermissionsEnum::ManageVehicles->value,
            PermissionsEnum::ManageJobTypes->value,
            PermissionsEnum::ManageEngineTypes->value,
            PermissionsEnum::ManageLoanTypes->value,
            PermissionsEnum::ManageChecklists->value,
            PermissionsEnum::ViewPurchaseOrders->value,
            PermissionsEnum::ManagePurchaseOrders->value,
            PermissionsEnum::ReceiveGoods->value,
            PermissionsEnum::ViewInventory->value,
            PermissionsEnum::TransferStock->value,
            PermissionsEnum::ViewServiceOrders->value,
            PermissionsEnum::ViewVehicles->value,
            PermissionsEnum::ViewIndicators->value,
            PermissionsEnum::ManageIndicators->value,
            PermissionsEnum::ViewAlerts->value,
        ]);
        Role::findOrCreate(RolesEnum::Approver->value)->givePermissionTo([
            PermissionsEnum::ViewMaintenanceCalendar->value,
            PermissionsEnum::ViewAssetLoans->value,
            PermissionsEnum::ApproveWarrantyWork->value,
            PermissionsEnum::ApproveServiceOrders->value,
            PermissionsEnum::EditServiceOrderItems->value,
            PermissionsEnum::ViewFinanceReport->value,
            PermissionsEnum::ViewInventoryAnalytics->value,
            PermissionsEnum::ApproveExpenses->value,
            PermissionsEnum::ApproveOdometerReadings->value,
            PermissionsEnum::ApproveVoids->value,
            PermissionsEnum::ViewPurchaseOrders->value,
            PermissionsEnum::ApprovePurchaseOrders->value,
            PermissionsEnum::ViewInventory->value,
            PermissionsEnum::ViewServiceOrders->value,
            PermissionsEnum::ViewIndicators->value,
            PermissionsEnum::ViewAlerts->value,
        ]);
        Role::findOrCreate(RolesEnum::Mechanic->value)->givePermissionTo([
            PermissionsEnum::ViewMaintenanceCalendar->value,
            PermissionsEnum::RequestEmergencyPurchases->value,
            PermissionsEnum::ExecuteServiceOrders->value,
            PermissionsEnum::ViewRequests->value,
            PermissionsEnum::ViewServiceOrders->value,
            PermissionsEnum::ScanCodes->value,
            PermissionsEnum::ViewVehicles->value,
            PermissionsEnum::ViewAlerts->value,
        ]);
        Role::findOrCreate(RolesEnum::User->value)->givePermissionTo([
            PermissionsEnum::ViewRequests->value,
        ]);

        // Permisos retirados: el de catálogos se dividió y el panel de Filament ya no existe.
        Permission::whereIn('name', ['manage-catalogs', 'access-admin-panel'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
