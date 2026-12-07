<?php

namespace App\Actions;

use App\Enums\LocationActionEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Enums\OfflineOperationTypeEnum;
use App\Models\OdometerReading;
use App\Models\OfflineOperation;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SyncOfflineOperation
{
    public function __construct(private ServiceActions $services, private FieldControlActions $control) {}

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

            try {
                [$status, $details] = DB::transaction(fn (): array => $this->apply($operation));
            } catch (ValidationException $exception) {
                [$status, $details] = [OfflineOperationStatusEnum::Conflict, str($exception->getMessage())->limit(497)->value()];
            }

            $operation->update(['status' => $status, 'details' => $details, 'synced_at' => now()]);

            return $operation;
        });
    }

    /** La oficina acepta (o reintenta) una operación en conflicto, o la descarta. */
    public function resolve(OfflineOperation $operation, bool $accept): void
    {
        DB::transaction(function () use ($operation, $accept): void {
            $operation = OfflineOperation::query()->lockForUpdate()->findOrFail($operation->id);

            abort_unless($operation->status === OfflineOperationStatusEnum::Conflict, 409);

            $reading = OdometerReading::find($operation->payload['reading_id'] ?? null);
            $reading?->update(['status' => $accept ? OdometerReadingStatusEnum::Valid : OdometerReadingStatusEnum::Rejected]);

            if ($accept) {
                $reading ? $reading->vehicle->update(['current_km' => $reading->km]) : $this->apply($operation);
            }

            $operation->update(['status' => $accept ? OfflineOperationStatusEnum::Applied : OfflineOperationStatusEnum::Rejected]);
        });
    }

    /** @return array{OfflineOperationStatusEnum, ?string} */
    private function apply(OfflineOperation $operation): array
    {
        $payload = $operation->payload;
        $user = $operation->user;
        $at = $operation->device_date;

        match (OfflineOperationTypeEnum::from($operation->type)) {
            OfflineOperationTypeEnum::OdometerReading => null,
            OfflineOperationTypeEnum::CreateService => $this->services->createOrder($payload, $user, $at, $operation->uuid),
            OfflineOperationTypeEnum::Warranty => $this->services->registerWarranty($payload, $user, $at),
            OfflineOperationTypeEnum::Start => $this->timed($operation, LocationActionEnum::Start),
            OfflineOperationTypeEnum::Pause => $this->timed($operation, LocationActionEnum::Pause),
            OfflineOperationTypeEnum::Resume => $this->timed($operation, LocationActionEnum::Resume),
            OfflineOperationTypeEnum::Finish => $this->timed($operation, LocationActionEnum::Finish),
            OfflineOperationTypeEnum::Checklist => $this->control->checklist($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::Evidence => $this->control->evidence($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::Signature => $this->control->signature($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::Material => $this->services->issueMaterial($this->order($operation), $at, $payload),
            OfflineOperationTypeEnum::Expense => $this->services->registerExpense($this->order($operation), $user, $at, $payload),
            OfflineOperationTypeEnum::Close => $this->services->close($this->order($operation), $at),
        };

        // La imagen ya está en disco: no se duplica en la base.
        $operation->payload = Arr::except($payload, 'image');

        // Las operaciones con kilometraje dejan además su lectura.
        return isset($payload['km']) ? $this->recordOdometer($operation) : [OfflineOperationStatusEnum::Applied, null];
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
            ->whereHas('serviceRequest', fn ($query) => $query->where('mechanic_id', $operation->user_id))
            ->first();

        return $order ?? throw ValidationException::withMessages(['operation' => __('The service order was not found.')]);
    }

    private function recordOdometer(OfflineOperation $operation): array
    {
        $data = Validator::make($operation->payload, [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'km' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'justification' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);
        $isLower = $data['km'] < $vehicle->current_km;

        $reading = OdometerReading::create([
            'vehicle_id' => $vehicle->id,
            'user_id' => $operation->user_id,
            'km' => $data['km'],
            'status' => $isLower ? OdometerReadingStatusEnum::Suspicious : OdometerReadingStatusEnum::Valid,
            'justification' => $data['justification'] ?? null,
            'date' => $operation->device_date,
        ]);

        if (! $isLower) {
            $vehicle->update(['current_km' => $data['km']]);

            return [OfflineOperationStatusEnum::Applied, null];
        }

        $operation->payload = [...$operation->payload, 'reading_id' => $reading->id];

        return [OfflineOperationStatusEnum::Conflict, __('Mileage :km is lower than the current :current.', ['km' => $data['km'], 'current' => $vehicle->current_km])];
    }
}
