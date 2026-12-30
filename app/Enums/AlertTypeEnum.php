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
    case OdometerWarning = 'ODOMETER_WARNING';
    case VoidPending = 'VOID_PENDING';
    case VoidResolved = 'VOID_RESOLVED';
    case SyncConflict = 'SYNC_CONFLICT';
    case StockDepleted = 'STOCK_DEPLETED';
    case SyncResolved = 'SYNC_RESOLVED';
    case NotificationFailed = 'NOTIFICATION_FAILED';
    case LoanDueSoon = 'LOAN_DUE_SOON';
    case LoanDueToday = 'LOAN_DUE_TODAY';
    case LoanOverdue = 'LOAN_OVERDUE';
    case MaintenanceDue = 'MAINTENANCE_DUE';
    case MaintenanceOverdue = 'MAINTENANCE_OVERDUE';
    case WarrantyWorkPending = 'WARRANTY_WORK_PENDING';
    case WarrantyWorkResolved = 'WARRANTY_WORK_RESOLVED';
    case EmergencyPurchaseRegistered = 'EMERGENCY_PURCHASE_REGISTERED';
    case OrderPendingApproval = 'ORDER_PENDING_APPROVAL';
    case OrderReviewed = 'ORDER_REVIEWED';
    case TakeoverPending = 'TAKEOVER_PENDING';
    case TakeoverResolved = 'TAKEOVER_RESOLVED';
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
            self::OdometerWarning => 'Unusual meter reading',
            self::VoidPending => 'Void request waiting for approval',
            self::VoidResolved => 'Void request resolved',
            self::SyncConflict => 'Sync conflict',
            self::StockDepleted => 'Stock depleted',
            self::SyncResolved => 'Sync conflict resolved',
            self::NotificationFailed => 'Notification could not be sent',
            self::LoanDueSoon => 'Loaned equipment due soon',
            self::LoanDueToday => 'Loaned equipment due today',
            self::LoanOverdue => 'Loaned equipment overdue',
            self::MaintenanceDue => 'Preventive maintenance due',
            self::MaintenanceOverdue => 'Preventive maintenance overdue',
            self::WarrantyWorkPending => 'Work under warranty waiting for approval',
            self::WarrantyWorkResolved => 'Work under warranty resolved',
            self::EmergencyPurchaseRegistered => 'Petty cash purchase to review',
            self::OrderPendingApproval => 'Service order waiting for approval',
            self::OrderReviewed => 'Service order reviewed',
            self::TakeoverPending => 'Request to join a service order',
            self::TakeoverResolved => 'Request to join a service order resolved',
            self::Test => 'Test notification',
        };
    }

    public function targetRole(): RolesEnum
    {
        return match ($this) {
            self::OutsideGeofence, self::PurchasePending, self::ExpensePending, self::OdometerWarning, self::VoidPending, self::WarrantyWorkPending, self::MaintenanceDue, self::MaintenanceOverdue, self::OrderPendingApproval, self::EmergencyPurchaseRegistered, self::TakeoverPending => RolesEnum::Approver,
            self::SyncResolved, self::VoidResolved, self::ExpenseResolved, self::WarrantyWorkResolved, self::OrderReviewed, self::TakeoverResolved => RolesEnum::Mechanic,
            self::NotificationFailed, self::Test => RolesEnum::Admin,
            default => RolesEnum::Office,
        };
    }

    /**
     * Roles que, además del destinatario del tipo, reciben el aviso.
     *
     * @return list<RolesEnum>
     */
    public function alsoNotifies(): array
    {
        return match ($this) {
            self::MaintenanceDue, self::MaintenanceOverdue => [RolesEnum::Office],
            self::LoanDueToday, self::LoanOverdue => [RolesEnum::Approver],
            default => [],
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
