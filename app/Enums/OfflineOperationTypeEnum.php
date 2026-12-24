<?php

namespace App\Enums;

/** Acciones que el mecánico puede hacer sin conexión. */
enum OfflineOperationTypeEnum: string
{
    case OdometerReading = 'odometer_reading';
    case CreateService = 'create_service';
    case Warranty = 'warranty_service';
    case WarrantyRequest = 'request_warranty_work';
    case Arrive = 'arrive_service';
    case Start = 'start_service';
    case Pause = 'pause_service';
    case Resume = 'resume_service';
    case Finish = 'finish_service';
    case TaskStart = 'start_task';
    case TaskPause = 'pause_task';
    case TaskComplete = 'complete_task';
    case TaskAdd = 'add_task';
    case AssignMechanics = 'assign_mechanics';
    case RequestTakeover = 'request_takeover';
    case Material = 'issue_material';
    case Expense = 'external_expense';
    case CustomerPart = 'customer_part';
    case Close = 'close_service';
    case Checklist = 'checklist';
    case Evidence = 'evidence';
    case DeleteEvidence = 'delete_evidence';
    case Signature = 'signature';
    case RequestVoid = 'request_void';
    case ReturnMaterial = 'return_material';
    case EmergencyPurchase = 'emergency_purchase';
    case RequestPurchase = 'request_purchase';
    case ReceivePurchase = 'receive_purchase';

    public function label(): string
    {
        return match ($this) {
            self::OdometerReading => __('Mileage reading'),
            self::CreateService => __('New service order'),
            self::Warranty => __('Warranty service'),
            self::WarrantyRequest => __('Request in-house work'),
            self::Arrive => __('Arrived at the vehicle'),
            self::Start => __('Start'),
            self::Pause => __('Pause'),
            self::Resume => __('Resume'),
            self::Finish => __('Finish'),
            self::TaskStart => __('Start task'),
            self::TaskPause => __('Pause task'),
            self::TaskComplete => __('Complete task'),
            self::TaskAdd => __('Add job'),
            self::AssignMechanics => __('Mechanics'),
            self::RequestTakeover => __('Request to join order'),
            self::Material => __('Material'),
            self::Expense => __('External expense'),
            self::CustomerPart => __('Customer-supplied part'),
            self::Close => __('Send for approval'),
            self::Checklist => __('Checklist'),
            self::Evidence => __('Photo'),
            self::DeleteEvidence => __('Delete photo'),
            self::Signature => __('Signature'),
            self::RequestVoid => __('Request void'),
            self::ReturnMaterial => __('Return material'),
            self::EmergencyPurchase => __('Petty cash purchase'),
            self::RequestPurchase => __('Emergency purchase'),
            self::ReceivePurchase => __('Confirm purchase'),
        };
    }
}
