<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ChecklistResultEnum;
use App\Enums\EvidenceTypeEnum;
use App\Enums\OwnershipEnum;
use App\Enums\RolesEnum;
use App\Enums\LocationActionEnum;
use App\Enums\LocationResultEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceSiteEnum;
use App\Models\ActivityLog;
use App\Models\Alert;

use App\Models\ChecklistTemplate;
use App\Models\ServiceOrder;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Control de campo (flujos 5 y 6): checklist, evidencias, firmas y ubicación. */
class FieldControlActions
{
    public function __construct(private Notifier $notifier) {}

    /** Varios mecánicos del taller pueden atender la orden; el principal y quien asigna se mantienen. */
    public function assignMechanics(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $workshopMechanics = User::role(RolesEnum::Mechanic->value)->where('active', true)->whereHas('workshops', fn ($query) => $query->whereKey($order->workshop_id))->pluck('id');
        $data = Validator::make($payload, ['mechanic_ids' => ['present', 'array'], 'mechanic_ids.*' => ['integer', Rule::in($workshopMechanics)]])->validate();

        DB::transaction(function () use ($order, $user, $at, $data): void {
            $old = ['mechanic_ids' => $order->assignedMechanics()->pluck('users.id')->all()];
            $ids = collect($data['mechanic_ids'])->push($order->serviceRequest->mechanic_id, $user->id)->unique();

            $order->assignedMechanics()->sync($ids->mapWithKeys(fn (int $id): array => [$id => in_array($id, $old['mechanic_ids'], true) ? [] : ['assigned_by_id' => $user->id, 'assigned_at' => $at]])->all());

            ActivityLog::record($order, ActivityActionEnum::Update, $old, ['mechanic_ids' => $ids->values()->all()]);
        });
    }

    public function checklist(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $this->ensureOpen($order);
        $data = Validator::make($payload, [
            'template_id' => ['required', 'exists:checklist_templates,id'],
            'answers' => ['required', 'array'],
            'answers.*.item_id' => ['required', 'integer', 'distinct'],
            'answers.*.result' => ['required', Rule::enum(ChecklistResultEnum::class)],
            'answers.*.note' => ['nullable', 'string', 'max:500'],
        ])->validate();
        $template = ChecklistTemplate::with('templateItems')->findOrFail($data['template_id']);
        $answers = collect($data['answers'])->whereIn('item_id', $template->templateItems->modelKeys());

        $this->ensure(! $order->serviceOrderChecklists()->where('stage', $template->stage)->exists(), __('That checklist was already recorded.'));
        $this->ensure($template->templateItems->where('required', true)->modelKeys() === [] || collect($template->templateItems->where('required', true)->modelKeys())->diff($answers->pluck('item_id'))->isEmpty(), __('Answer all required checklist points.'));

        $order->serviceOrderChecklists()
            ->create(['template_id' => $template->id, 'completed_by_id' => $user->id, 'stage' => $template->stage, 'date' => $at])
            ->answers()->createMany($answers->all());
    }

    public function evidence(ServiceOrder $order, Carbon $at, array $payload): void
    {
        $this->ensureOpen($order);
        $data = Validator::make($payload, [
            'type' => ['required', Rule::enum(EvidenceTypeEnum::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ])->validate();

        $order->evidences()->create([...$data, 'file_url' => $this->storeImage("service-orders/{$order->id}", $payload['image'] ?? null), 'disk' => config('filesystems.uploads_disk'), 'device_date' => $at]);
    }

    /** Elimina una foto de la orden; si ya no existe (otro envío la quitó) no hay nada que hacer. */
    public function deleteEvidence(ServiceOrder $order, array $payload): void
    {
        $this->ensureOpen($order);

        $evidence = $order->evidences()->find($payload['evidence_id'] ?? null);

        if (! $evidence) {
            return;
        }

        Storage::disk($evidence->disk)->delete($evidence->file_url);
        $evidence->delete();
    }

    public function signature(ServiceOrder $order, Carbon $at, array $payload): void
    {
        $this->ensureOpen($order);
        $data = Validator::make($payload, [
            // Solo se firma la entrega, al final del trabajo.
            'stage' => ['required', Rule::in([CheckStageEnum::CheckOut->value])],
            'signer_name' => ['required', 'string', 'max:150'],
        ])->validate();

        $this->ensure($order->finished_at !== null, __('Finish the work before signing.'));
        $this->ensure(! $order->signatures()->where('stage', $data['stage'])->exists(), __('That signature was already recorded.'));

        $order->signatures()->create([...$data, 'signature_url' => $this->storeImage("service-orders/{$order->id}", $payload['image'] ?? null), 'disk' => config('filesystems.uploads_disk'), 'date' => $at]);
    }

    /** La ubicación nunca bloquea: solo clasifica, guarda y avisa. */
    public function location(ServiceOrder $order, User $user, Carbon $at, LocationActionEnum $action, array $payload): void
    {
        $data = Validator::make($payload, [
            'location.latitude' => ['required', 'numeric', 'between:-90,90'],
            'location.longitude' => ['required', 'numeric', 'between:-180,180'],
            'location.accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Sin GPS no hay punto: el evento queda como no validado.
        $point = $data->fails() ? null : $data->validated()['location'];
        $workshop = $order->workshop;
        $accuracy = isset($point['accuracy']) ? min((float) $point['accuracy'], 999999) : null;
        $distance = $point && $workshop->latitude !== null && $workshop->longitude !== null
            ? min($this->distance($workshop, (float) $point['latitude'], (float) $point['longitude']), 99999999)
            : null;
        $maxAccuracy = (float) SystemSetting::find('gps_max_accuracy_m')?->value;

        // Un GPS impreciso no invalida el punto si, aun con todo su margen de error, cae dentro del radio.
        $inconclusive = $maxAccuracy > 0 && $accuracy > $maxAccuracy && $distance + $accuracy > $workshop->radius_meters;

        $result = match (true) {
            // Un rescate en ruta no se compara con el área del taller.
            $order->site === ServiceSiteEnum::Road, ! $workshop->requires_location, $distance === null, $inconclusive => LocationResultEnum::NotValidated,
            $distance <= $workshop->radius_meters => LocationResultEnum::Inside,
            $distance <= $workshop->radius_meters + $workshop->tolerance_meters => LocationResultEnum::Tolerance,
            default => LocationResultEnum::Outside,
        };

        $order->locationEvents()->create([
            'user_id' => $user->id,
            'pause_id' => in_array($action, [LocationActionEnum::Pause, LocationActionEnum::Resume], true) ? $order->pauses()->latest('id')->value('id') : null,
            'action' => $action,
            'latitude' => $point['latitude'] ?? null,
            'longitude' => $point['longitude'] ?? null,
            'accuracy_meters' => $accuracy,
            'distance_meters' => $distance,
            'result' => $result,
            'comment' => str($payload['comment'] ?? '')->limit(497)->value() ?: null,
            'device_date' => $at,
            'server_date' => now(),
        ]);

        if ($result === LocationResultEnum::Outside) {
            $this->alertOutside($order, $user, $action);
        }
    }

    /** Requisitos para iniciar (entrada) y cerrar (salida) una orden. */
    public function ensureChecklist(ServiceOrder $order, CheckStageEnum $stage): void
    {
        if (SystemSetting::find('checklist_required')?->value !== '1' || ! ChecklistTemplate::where(['stage' => $stage, 'active' => true])->exists()) {
            return;
        }

        $this->ensure($order->serviceOrderChecklists()->where('stage', $stage)->exists(), __('Complete the :stage checklist first.', ['stage' => $stage->label()]));
    }

    /** Cuentan las fotos del final del trabajo; en un rescate, todas (incluida la de antes). */
    public function ensureEvidence(ServiceOrder $order): void
    {
        $minimum = (int) SystemSetting::find('min_evidence_photos')?->value;

        $counted = $order->evidences()->when($order->site !== ServiceSiteEnum::Road, fn ($query) => $query->where('device_date', '>=', $order->finished_at))->count();

        $this->ensure($counted >= $minimum, __('Add at least :count photos before closing.', ['count' => $minimum]));

        if ($order->site === ServiceSiteEnum::Road) {
            // La de antes la exige el teléfono al finalizar; aquí, ya terminado el trabajo, no se podría tomar.
            $this->ensure($order->evidences()->where('type', EvidenceTypeEnum::After)->exists(), __('A roadside rescue is missing these photos: :types.', ['types' => EvidenceTypeEnum::After->label()]));
        }
    }

    /** La firma de entrega es obligatoria en equipos externos; en los propios, solo si la configuración la exige. */
    public function ensureSignature(ServiceOrder $order): void
    {
        if ($order->serviceRequest->vehicle->ownership !== OwnershipEnum::External && SystemSetting::find('signature_required')?->value !== '1') {
            return;
        }

        $this->ensure($order->signatures()->where('stage', CheckStageEnum::CheckOut)->exists(), __('The signature is required to close the order.'));
    }

    /** Distancia en metros (Haversine). */
    private function distance(Workshop $workshop, float $latitude, float $longitude): float
    {
        $a = sin(deg2rad($latitude - (float) $workshop->latitude) / 2) ** 2
            + cos(deg2rad((float) $workshop->latitude)) * cos(deg2rad($latitude)) * sin(deg2rad($longitude - (float) $workshop->longitude) / 2) ** 2;

        return round(12742000 * asin(min(1, sqrt($a))), 2);
    }

    private function alertOutside(ServiceOrder $order, User $user, LocationActionEnum $action): void
    {
        $this->notifier->raise(AlertTypeEnum::OutsideGeofence, $order, __(':user recorded ":action" outside the workshop area (order #:id).', ['user' => $user->name, 'action' => $action->label(), 'id' => $order->id]));
    }

    /** Guarda en disco privado una imagen enviada como data URL y devuelve su ruta. */
    public function storeImage(string $directory, mixed $dataUrl): string
    {
        $this->ensure(is_string($dataUrl) && preg_match('#^data:image/(jpeg|png);base64,#', $dataUrl, $match) === 1, __('The image is not valid.'));
        $binary = base64_decode(Str::after($dataUrl, ','), true);

        $this->ensure($binary !== false && strlen($binary) <= 4 * 1024 * 1024, __('The image is not valid.'));

        [$width, $height, $type] = getimagesizefromstring($binary) ?: [0, 0, 0];
        $this->ensure($width * $height > 0 && $width * $height <= 25_000_000 && in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true), __('The image is not valid.'));
        $path = "{$directory}/".Str::uuid().($match[1] === 'png' ? '.png' : '.jpg');
        Storage::disk(config('filesystems.uploads_disk'))->put($path, $binary);

        return $path;
    }

    private function ensureOpen(ServiceOrder $order): void
    {
        $this->ensure(! in_array($order->status, [ServiceOrderStatusEnum::PendingApproval, ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), __('Only open orders can be changed.'));
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
