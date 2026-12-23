<?php

namespace App\Enums;

/** Tipos de alerta del sistema. Se crean en `alert_types` al usarse por primera vez. */
enum AlertTypeEnum: string
{
    case PartReplacement = 'PART_REPLACEMENT';
    case WarrantyExpiration = 'WARRANTY_EXPIRATION';
    case IndicatorThreshold = 'INDICATOR_THRESHOLD';
    case OutsideGeofence = 'OUTSIDE_GEOFENCE';
    case PurchasePending = 'PURCHASE_PENDING';
    case PurchaseResolved = 'PURCHASE_RESOLVED';
    case ExpensePending = 'EXPENSE_PENDING';
    case ExpenseResolved = 'EXPENSE_RESOLVED';
    case OdometerPending = 'ODOMETER_PENDING';
    case OdometerResolved = 'ODOMETER_RESOLVED';
    case VoidPending = 'VOID_PENDING';
    case VoidResolved = 'VOID_RESOLVED';
    case SyncConflict = 'SYNC_CONFLICT';
    case StockDepleted = 'STOCK_DEPLETED';
    case SyncResolved = 'SYNC_RESOLVED';
    case NotificationFailed = 'NOTIFICATION_FAILED';
    case LoanDueSoon = 'LOAN_DUE_SOON';
    case LoanOverdue = 'LOAN_OVERDUE';
    case MaintenanceDue = 'MAINTENANCE_DUE';
    case WarrantyWorkPending = 'WARRANTY_WORK_PENDING';
    case WarrantyWorkResolved = 'WARRANTY_WORK_RESOLVED';
    case EmergencyPurchaseRegistered = 'EMERGENCY_PURCHASE_REGISTERED';
    case OrderPendingApproval = 'ORDER_PENDING_APPROVAL';
    case OrderReviewed = 'ORDER_REVIEWED';
    case Test = 'TEST';

    /** Nombre guardado en la base (en inglés; se traduce al mostrar). */
    public function title(): string
    {
        return match ($this) {
            self::PartReplacement => 'Part replacement due',
            self::WarrantyExpiration => 'Vehicle warranty about to expire',
            self::IndicatorThreshold => 'Indicator above threshold',
            self::OutsideGeofence => 'Service outside the workshop area',
            self::PurchasePending => 'Purchase order waiting for approval',
            self::PurchaseResolved => 'Purchase order resolved',
            self::ExpensePending => 'Expense waiting for approval',
            self::ExpenseResolved => 'Expense resolved',
            self::OdometerPending => 'Mileage waiting for approval',
            self::OdometerResolved => 'Mileage reading resolved',
            self::VoidPending => 'Void request waiting for approval',
            self::VoidResolved => 'Void request resolved',
            self::SyncConflict => 'Sync conflict',
            self::StockDepleted => 'Stock depleted',
            self::SyncResolved => 'Sync conflict resolved',
            self::NotificationFailed => 'Notification could not be sent',
            self::LoanDueSoon => 'Loaned equipment due soon',
            self::LoanOverdue => 'Loaned equipment overdue',
            self::MaintenanceDue => 'Preventive maintenance due',
            self::WarrantyWorkPending => 'Work under warranty waiting for approval',
            self::WarrantyWorkResolved => 'Work under warranty resolved',
            self::EmergencyPurchaseRegistered => 'Petty cash purchase to review',
            self::OrderPendingApproval => 'Service order waiting for approval',
            self::OrderReviewed => 'Service order reviewed',
            self::Test => 'Test notification',
        };
    }

    public function targetRole(): RolesEnum
    {
        return match ($this) {
            self::OutsideGeofence, self::PurchasePending, self::ExpensePending, self::OdometerPending, self::VoidPending, self::WarrantyWorkPending, self::OrderPendingApproval, self::EmergencyPurchaseRegistered => RolesEnum::Approver,
            self::OdometerResolved, self::SyncResolved, self::VoidResolved, self::ExpenseResolved, self::WarrantyWorkResolved, self::OrderReviewed => RolesEnum::Mechanic,
            self::NotificationFailed, self::Test => RolesEnum::Admin,
            default => RolesEnum::Office,
        };
    }

    public function leadDays(): int
    {
        return match ($this) {
            self::PartReplacement => 15,
            self::LoanDueSoon => 3,
            self::MaintenanceDue => 7,
            self::WarrantyExpiration => 30,
            default => 0,
        };
    }
}
