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
            PermissionsEnum::ReviewSyncConflicts->value,
            PermissionsEnum::ManageServiceOrders->value,
            PermissionsEnum::AccessAdminPanel->value,
            PermissionsEnum::ManageSuppliers->value,
            PermissionsEnum::ManageItems->value,
            PermissionsEnum::ManageCompanies->value,
            PermissionsEnum::ManageWorkshops->value,
            PermissionsEnum::ManageVehicles->value,
            PermissionsEnum::ManageJobTypes->value,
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
            PermissionsEnum::ApproveExpenses->value,
            PermissionsEnum::ApproveOdometerReadings->value,
            PermissionsEnum::ApproveVoids->value,
            PermissionsEnum::AccessAdminPanel->value,
            PermissionsEnum::ViewPurchaseOrders->value,
            PermissionsEnum::ApprovePurchaseOrders->value,
            PermissionsEnum::ViewInventory->value,
            PermissionsEnum::ViewServiceOrders->value,
            PermissionsEnum::ViewIndicators->value,
            PermissionsEnum::ViewAlerts->value,
        ]);
        Role::findOrCreate(RolesEnum::Mechanic->value)->givePermissionTo([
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

        // Reemplazado por un permiso por catálogo.
        Permission::where('name', 'manage-catalogs')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
