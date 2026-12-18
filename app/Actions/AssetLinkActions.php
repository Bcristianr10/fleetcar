<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AssetCategoryEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\ActivityLog;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use Illuminate\Validation\ValidationException;

/**
 * Asocia un generador a un chasis y los separa. Lo usan las órdenes de servicio
 * (al cerrarse) y el catálogo de vehículos (de forma aislada).
 */
class AssetLinkActions
{
    /** Valida que el par sea un generador y un chasis, y que estén libres. */
    public function ensureCanAttach(Vehicle $generator, Vehicle $chassis, string $field = 'operation'): void
    {
        $this->ensurePair($generator, $chassis, $field);
        $this->ensure($generator->mounted_on_id === null, __(':plate is already mounted on a chassis.', ['plate' => $generator->plate]), $field);
        $this->ensure(! $chassis->mountedUnit()->exists(), __(':plate already carries a generator.', ['plate' => $chassis->plate]), $field);
    }

    /** Valida que sigan asociados entre sí. */
    public function ensureCanDetach(Vehicle $generator, Vehicle $chassis, string $field = 'operation'): void
    {
        $this->ensurePair($generator, $chassis, $field);
        $this->ensure($generator->mounted_on_id === $chassis->id, __(':generator is not mounted on :chassis.', ['generator' => $generator->plate, 'chassis' => $chassis->plate]), $field);
    }

    public function attach(Vehicle $generator, Vehicle $chassis, string $field = 'operation'): void
    {
        $this->ensureCanAttach($generator, $chassis, $field);
        $this->link($generator, $chassis->id);
    }

    public function detach(Vehicle $generator, Vehicle $chassis, string $field = 'operation'): void
    {
        $this->ensureCanDetach($generator, $chassis, $field);
        $this->link($generator, null);
    }

    /** Aplica lo que pidió la orden al cerrarse. */
    public function apply(ServiceRequest $request): void
    {
        if (! in_array($request->type, [ServiceRequestTypeEnum::Attach, ServiceRequestTypeEnum::Detach], true)) {
            return;
        }

        [$generator, $chassis] = $this->orderPair($request->vehicle, $request->linkedVehicle);

        $request->type === ServiceRequestTypeEnum::Attach ? $this->attach($generator, $chassis) : $this->detach($generator, $chassis);
    }

    /**
     * Deja al equipo asociado solo con $counterpartId (o libre si es nulo): el chasis de un generador
     * o el generador de un chasis. Es la vía del catálogo.
     */
    public function assign(Vehicle $vehicle, ?int $counterpartId, string $field): void
    {
        $current = match ($vehicle->category) {
            AssetCategoryEnum::Generator => $vehicle->mountedOn,
            AssetCategoryEnum::Chassis => $vehicle->mountedUnit,
            default => null,
        };

        if ($current?->id === $counterpartId) {
            return;
        }

        $this->ensure($counterpartId === null || in_array($vehicle->category, [AssetCategoryEnum::Generator, AssetCategoryEnum::Chassis], true), __('Only chassis and generators can be associated.'), $field);

        if ($current !== null) {
            [$generator, $chassis] = $this->orderPair($vehicle, $current);
            $this->detach($generator, $chassis, $field);
        }

        if ($counterpartId !== null) {
            [$generator, $chassis] = $this->orderPair($vehicle, Vehicle::findOrFail($counterpartId));
            $this->attach($generator, $chassis, $field);
        }
    }

    /** @return array{Vehicle, Vehicle} [generador, chasis] sin importar cuál se dio primero */
    public function orderPair(Vehicle $first, ?Vehicle $second): array
    {
        $this->ensure($second !== null, __('Choose the equipment to associate.'));

        return $first->category === AssetCategoryEnum::Generator ? [$first, $second] : [$second, $first];
    }

    private function ensurePair(Vehicle $generator, Vehicle $chassis, string $field): void
    {
        $this->ensure($generator->category === AssetCategoryEnum::Generator && $chassis->category === AssetCategoryEnum::Chassis, __('A generator can only be associated with a chassis.'), $field);
    }

    private function link(Vehicle $generator, ?int $chassisId): void
    {
        $old = ['mounted_on_id' => $generator->mounted_on_id];

        $generator->update(['mounted_on_id' => $chassisId]);
        ActivityLog::record($generator, ActivityActionEnum::Update, $old, ['mounted_on_id' => $chassisId]);
    }

    private function ensure(bool $condition, string $message, string $field = 'operation'): void
    {
        throw_unless($condition, ValidationException::withMessages([$field => $message]));
    }
}
