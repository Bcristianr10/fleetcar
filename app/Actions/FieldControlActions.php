<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ChecklistResultEnum;
use App\Enums\EvidenceTypeEnum;
use App\Enums\LocationActionEnum;
use App\Enums\LocationResultEnum;
use App\Models\Alert;
use App\Models\AlertType;
use App\Models\ChecklistTemplate;
use App\Models\ServiceOrder;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Control de campo (flujos 5 y 6): checklist, evidencias, firmas y ubicación. */
class FieldControlActions
{
    public function checklist(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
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
        $data = Validator::make($payload, [
            'type' => ['required', Rule::enum(EvidenceTypeEnum::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ])->validate();

        $order->evidences()->create([...$data, 'file_url' => $this->storeImage("service-orders/{$order->id}", $payload['image'] ?? null), 'device_date' => $at]);
    }

    public function signature(ServiceOrder $order, Carbon $at, array $payload): void
    {
        $data = Validator::make($payload, [
            'stage' => ['required', Rule::enum(CheckStageEnum::class)],
            'signer_name' => ['required', 'string', 'max:150'],
            'signer_document' => ['required', 'string', 'max:30'],
        ])->validate();

        $this->ensure(! $order->signatures()->where('stage', $data['stage'])->exists(), __('That signature was already recorded.'));

        $order->signatures()->create([...$data, 'signature_url' => $this->storeImage("service-orders/{$order->id}", $payload['image'] ?? null), 'date' => $at]);
    }

    /** La ubicación nunca bloquea: solo clasifica, guarda y avisa. */
    public function location(ServiceOrder $order, User $user, Carbon $at, LocationActionEnum $action, array $payload): void
    {
        $data = Validator::make($payload, [
            'location.latitude' => ['required', 'numeric', 'between:-90,90'],
            'location.longitude' => ['required', 'numeric', 'between:-180,180'],
            'location.accuracy' => ['nullable', 'numeric', 'min:0'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        // Sin GPS no hay punto que guardar.
        if ($data->fails()) {
            return;
        }

        $point = $data->validated()['location'];
        $workshop = $order->workshop;
        $accuracy = isset($point['accuracy']) ? min((float) $point['accuracy'], 999999) : null;
        $distance = $workshop->latitude !== null && $workshop->longitude !== null
            ? min($this->distance($workshop, (float) $point['latitude'], (float) $point['longitude']), 99999999)
            : null;
        $maxAccuracy = (float) SystemSetting::find('gps_max_accuracy_m')?->value;

        $result = match (true) {
            ! $workshop->requires_location, $distance === null, $maxAccuracy > 0 && $accuracy > $maxAccuracy => LocationResultEnum::NotValidated,
            $distance <= $workshop->radius_meters => LocationResultEnum::Inside,
            $distance <= $workshop->radius_meters + $workshop->tolerance_meters => LocationResultEnum::Tolerance,
            default => LocationResultEnum::Outside,
        };

        $order->locationEvents()->create([
            'user_id' => $user->id,
            'pause_id' => in_array($action, [LocationActionEnum::Pause, LocationActionEnum::Resume], true) ? $order->pauses()->latest('id')->value('id') : null,
            'action' => $action,
            'latitude' => $point['latitude'],
            'longitude' => $point['longitude'],
            'accuracy_meters' => $accuracy,
            'distance_meters' => $distance,
            'result' => $result,
            'comment' => $payload['comment'] ?? null,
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

    public function ensureEvidence(ServiceOrder $order): void
    {
        $minimum = (int) SystemSetting::find('min_evidence_photos')?->value;

        $this->ensure($order->evidences()->count() >= $minimum, __('Add at least :count photos before closing.', ['count' => $minimum]));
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
        $type = AlertType::where(['code' => 'OUTSIDE_GEOFENCE', 'active' => true])->first();

        $type?->alerts()->create([
            'entity' => 'service_orders',
            'entity_id' => $order->id,
            'message' => __(':user recorded ":action" outside the workshop area (order #:id).', ['user' => $user->name, 'action' => $action->label(), 'id' => $order->id]),
            'status' => AlertStatusEnum::Triggered,
            'created_on' => now(),
            'triggered_at' => now(),
        ]);
    }

    /** Guarda en disco privado una imagen enviada como data URL y devuelve su ruta. */
    public function storeImage(string $directory, mixed $dataUrl): string
    {
        $this->ensure(is_string($dataUrl) && preg_match('#^data:image/(jpeg|png);base64,#', $dataUrl, $match) === 1, __('The image is not valid.'));
        $binary = base64_decode(Str::after($dataUrl, ','), true);

        $this->ensure($binary !== false && strlen($binary) <= 4 * 1024 * 1024 && getimagesizefromstring($binary) !== false, __('The image is not valid.'));
        $path = "{$directory}/".Str::uuid().($match[1] === 'png' ? '.png' : '.jpg');
        Storage::disk('local')->put($path, $binary);

        return $path;
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
