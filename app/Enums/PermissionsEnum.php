<?php

namespace App\Enums;

enum PermissionsEnum: string
{
    case AccessAdminPanel = 'access-admin-panel';
    case ViewUsers = 'view-users';
    case CreateUsers = 'create-users';
    case UpdateUsers = 'update-users';
    case DeleteUsers = 'delete-users';
    case ExecuteServiceOrders = 'execute-service-orders';
    case ReviewSyncConflicts = 'review-sync-conflicts';
    case ApproveExpenses = 'approve-expenses';
    case ApproveOdometerReadings = 'approve-odometer-readings';
    case ApproveVoids = 'approve-voids';
    case ViewRequests = 'view-requests';
    case ViewServiceOrders = 'view-service-orders';
    case ManageServiceOrders = 'manage-service-orders';
    case ScanCodes = 'scan-codes';
    case ViewVehicles = 'view-vehicles';
    case ManageVehicles = 'manage-vehicles';
    case ManageJobTypes = 'manage-job-types';
    case ManageChecklists = 'manage-checklists';
    case ViewIndicators = 'view-indicators';
    case ManageIndicators = 'manage-indicators';
    case ViewAlerts = 'view-alerts';
    case ManageSuppliers = 'manage-suppliers';
    case ManageItems = 'manage-items';
    case ManageCompanies = 'manage-companies';
    case ManageWorkshops = 'manage-workshops';
    case ViewPurchaseOrders = 'view-purchase-orders';
    case ManagePurchaseOrders = 'manage-purchase-orders';
    case ApprovePurchaseOrders = 'approve-purchase-orders';
    case ApproveOwnPurchaseOrders = 'approve-own-purchase-orders';
    case ReceiveGoods = 'receive-goods';
    case ViewInventory = 'view-inventory';
    case TransferStock = 'transfer-stock';

    public function label(): string
    {
        return match ($this) {
            self::AccessAdminPanel => __('Access admin panel'),
            self::ViewUsers => __('View users'),
            self::CreateUsers => __('Create users'),
            self::UpdateUsers => __('Edit users'),
            self::DeleteUsers => __('Delete users'),
            self::ExecuteServiceOrders => __('Execute service orders'),
            self::ReviewSyncConflicts => __('Review sync conflicts'),
            self::ApproveExpenses => __('Approve expenses'),
            self::ApproveOdometerReadings => __('Approve odometer readings'),
            self::ApproveVoids => __('Approve order voids'),
            self::ViewRequests => __('View requests'),
            self::ViewServiceOrders => __('View service orders'),
            self::ManageServiceOrders => __('Reassign and void service orders'),
            self::ScanCodes => __('Scan codes'),
            self::ViewVehicles => __('View vehicles'),
            self::ManageVehicles => __('Manage vehicles'),
            self::ManageJobTypes => __('Manage job types'),
            self::ManageChecklists => __('Manage checklists'),
            self::ViewIndicators => __('View indicators'),
            self::ManageIndicators => __('Manage indicator thresholds'),
            self::ViewAlerts => __('View alerts'),
            self::ManageSuppliers => __('Manage suppliers'),
            self::ManageItems => __('Manage items'),
            self::ManageCompanies => __('Manage companies'),
            self::ManageWorkshops => __('Manage workshops'),
            self::ViewPurchaseOrders => __('View purchase orders'),
            self::ManagePurchaseOrders => __('Manage purchase orders'),
            self::ApprovePurchaseOrders => __('Approve purchase orders'),
            self::ApproveOwnPurchaseOrders => __('Approve own purchase orders'),
            self::ReceiveGoods => __('Receive goods'),
            self::ViewInventory => __('View inventory'),
            self::TransferStock => __('Transfer stock'),
        };
    }
}
