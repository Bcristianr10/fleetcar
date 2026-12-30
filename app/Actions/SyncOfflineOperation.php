<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\LocationActionEnum;
use App\Enums\MeterTypeEnum;
use App\Models\ActivityLog;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Enums\OfflineOperationTypeEnum;
use App\Enums\ServiceSiteEnum;
use App\Models\OfflineOperation;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SyncOfflineOperation
{
    public function __construct(private ServiceActions $services, private FieldControlActions $control, private OdometerActions $odometer, private Notifier $notifier, private VoidActions $voids, private PurchaseOrderActions $purchases, private TaskActions $tasks, private TakeoverActions $takeovers) {}

    /**
     * Aplica una operación del teléfono. Es idempotente: reenviar el mismo uuid no la repite.
     *
     * @param  array{uuid: string, type: string, payload: array<string, mixed>, device_date: string}  $data
     */
    public function handle(array $data, User $user): OfflineOperation
    {
        return DB::transaction(function () use ($data, $user): OfflineOperation {
            $operation = OfflineOperation::query()->lockForUpdate()->firstOrCreate(['uuid' => $data['uuid']], [
                'user_id' => $user->id,
                'type' => $data['type'],
                'payload' => $data['payload'],
                'device_date' => Carbon::parse($data['device_date'])->utc(),
                'status' => OfflineOperationStatusEnum::Pending,
            ]);

            abort_unless($operation->user_id === $user->id, 403);

            if ($operation->status !== OfflineOperationStatusEnum::Pending) {
                return $operation;
            }

            $payload = $operation->payload;

            try {
                [$status, $details] = DB::transaction(fn (): array => $this->apply($operation));
            } catch (Throwable $exception) {
                // Un bloqueo transitorio no es un conflicto: la operación sigue pendiente y el teléfono la reenvía.
                if ($exception instanceof QueryException && str_contains($exception->getMessage(), 'database is locked')) {
                    throw $exception;
                }

                // Un error inesperado tampoco detiene la cola: la oficina decide si se reintenta.
                if (! $exception instanceof ValidationException) {
                    report($exception);
                }

                $operation->payload = $payload;
                [$status, $details] = [OfflineOperationStatusEnum::Conflict, $exception instanceof ValidationException
                    ? str($exception->getMessage())->limit(497)->value()
                    : __('The server could not process this action.')];
            }

            $operation->update(['status' => $status, 'details' => $details, 'synced_at' => now()]);

            if ($status === OfflineOperationStatusEnum::Conflict) {
                $this->notifier->raise(AlertTypeEnum::SyncConflict, $operation, "{$user->name}: {$details}");
            }

            return $operation;
        });
    }

    /** La oficina acepta (o reintenta) una operación en conflicto, o la descarta. */
    public function resolve(OfflineOperation $operation, bool $accept): void
    {
        DB::transaction(function () use ($operation, $accept): void {
            $operation = OfflineOperation::query()->lockForUpdate()->findOrFail($operation->id);

            abort_unless($operation->status === OfflineOperationStatusEnum::Conflict, 409);

            // Las lecturas de kilometraje las decide el aprobador.
            abort_if(isset($operation->payload['reading_id']), 409);

            if ($accept) {
                $this->apply($operation);
            }

            $operation->update(['status' => $accept ? OfflineOperationStatusEnum::Applied : OfflineOperationStatusEnum::Rejected]);

            ActivityLog::record($operation, $accept ? ActivityActionEnum::Approve : ActivityActionEnum::Reject);
            $this->notifier->raise(AlertTypeEnum::SyncResolved, $operation, __('Your action ":action" is now :status.', [
                'action' => OfflineOperationTypeEnum::from($operation->type)->label(), 'status' => $operation->status->label(),
            ]), $operation->user);
        });
    }

    /** @return array{OfflineOperationStatusEnum, ?string} */
    private function apply(OfflineOperation $operation): array
    {
        $payload = $operation->payload;
        $user = $operation->user;
        $at = $operation->device_date;

        $result = match (OfflineOperationTypeEnum::from($operation->type)) {
            OfflineOperationTypeEnum::OdometerReading => null,
            OfflineOperationTypeEnum::CreateService => $this->open($operation),
            OfflineOperationTypeEnum::Warranty => $this->services->registerWarranty($payload, $user, $at),
            OfflineOperationTypeEnum::WarrantyRequest => $this->services->requestWarrantyWork($payload, $user, $at),
            OfflineOperationTypeEnum::Arrive => $this->recordRoadLocation($this->order($operation), $operation, LocationActionEnum::Arrive),
            OfflineOperationTypeEnum::Start => $this->timed($operation, LocationActionEnum::Start),
            OfflineOperationTypeEnum::Pause => $this->timed($operation, LocationActionEnum::Pause),
            OfflineOperationTypeEnum::Resume => $this->timed($operation, LocationActionEnum::Resume),
            OfflineOperationTypeEnum::Finish => $this->timed($operation, LocationActionEnum::Finish),
            OfflineOperationTypeEnum::Checklist => $this->control->checklist($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::Evidence => $this->control->evidence($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::DeleteEvidence => $this->control->deleteEvidence($this->order($operation), $payload),
            OfflineOperationTypeEnum::Signature => $this->control->signature($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::TaskStart => $this->tasks->start($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::TaskPause => $this->tasks->pause($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::TaskComplete => $this->tasks->complete($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::TaskAdd => $this->tasks->add($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::AssignMechanics => $this->control->assignMechanics($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::RequestTakeover => $this->takeovers->request($user, $payload),
            OfflineOperationTypeEnum::Material => $this->services->issueMaterial($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::Expense => $this->services->registerExpense($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::CustomerPart => $this->services->registerCustomerPart($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::Close => $this->close($operation),
            OfflineOperationTypeEnum::RequestVoid => $this->voids->request($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::ReturnMaterial => $this->voids->returnMaterial($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::RequestPurchase => $this->purchases->requestFromService($this->order($operation), $user, $payload),
            OfflineOperationTypeEnum::EmergencyPurchase => $this->purchases->registerEmergency($this->order($operation), $user, $payload, $this->control),
            OfflineOperationTypeEnum::ReceivePurchase => $this->purchases->receiveFromService($this->order($operation), $user, $payload, $this->control),
        };

        // La imagen ya está en disco: no se duplica en la base.
        $operation->payload = Arr::except($payload, ['image', 'images']);

        // Las operaciones con kilometraje dejan además su lectura.
        if ((! isset($payload['km']) && ! isset($payload['hours'])) || Vehicle::find($payload['vehicle_id'] ?? null)?->meter_type === MeterTypeEnum::None) {
            return [OfflineOperationStatusEnum::Applied, null];
        }

        $reading = $this->odometer->record($payload, $user->id, $at, match (true) {
            $result instanceof ServiceOrder => $result->service_request_id,
            $result instanceof ServiceRequest => $result->id,
            default => null,
        });

        return [OfflineOperationStatusEnum::Applied, $reading->status === OdometerReadingStatusEnum::Warning ? __('The reading was saved and flagged as unusual.') : null];
    }

    /** En un rescate en ruta también se guarda dónde se abrió y dónde se cerró la orden. */
    private function open(OfflineOperation $operation): ServiceOrder
    {
        $order = $this->services->createOrder($operation->payload, $operation->user, $operation->device_date, $operation->uuid);
        $this->recordRoadLocation($order, $operation, LocationActionEnum::Open);

        return $order;
    }

    private function close(OfflineOperation $operation): void
    {
        $order = $this->order($operation);
        $this->services->close($order, $operation->device_date, $operation->payload, $operation->user);
        $this->recordRoadLocation($order, $operation, LocationActionEnum::Close);
    }

    private function recordRoadLocation(ServiceOrder $order, OfflineOperation $operation, LocationActionEnum $action): void
    {
        if ($order->site === ServiceSiteEnum::Road) {
            $this->control->location($order, $operation->user, $operation->device_date, $action, $operation->payload);
        }
    }

    /** Acciones del cronómetro: cambian la orden y registran dónde ocurrieron. */
    private function timed(OfflineOperation $operation, LocationActionEnum $action): void
    {
        $order = $this->order($operation);

        match ($action) {
            LocationActionEnum::Start => $this->services->start($order, $operation->device_date),
            LocationActionEnum::Pause => $this->services->pause($order, $operation->device_date, $operation->payload),
            LocationActionEnum::Resume => $this->services->resume($order, $operation->device_date),
            LocationActionEnum::Finish => $this->services->finish($order, $operation->device_date),
        };

        $this->control->location($order, $operation->user, $operation->device_date, $action, $operation->payload);
    }

    private function order(OfflineOperation $operation): ServiceOrder
    {
        $order = ServiceOrder::query()->lockForUpdate()
            ->where('uuid', $operation->payload['order_uuid'] ?? null)
            ->where(fn ($query) => $query->whereHas('serviceRequest', fn ($query) => $query->where('mechanic_id', $operation->user_id))
                ->orWhereHas('assignedMechanics', fn ($query) => $query->whereKey($operation->user_id)))
            ->first();

        return $order ?? throw ValidationException::withMessages(['operation' => __('The service order was not found.')]);
    }
}
