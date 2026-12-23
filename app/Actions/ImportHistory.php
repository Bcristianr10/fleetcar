<?php

namespace App\Actions;

use App\Enums\AssetCategoryEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\Company;
use App\Models\EngineType;
use App\Models\HistoricalPartUsage;
use App\Models\JobCategory;
use App\Models\Item;
use App\Models\JobType;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Ramsey\Uuid\Uuid;
use Throwable;

/**
 * Carga inicial del histórico a partir de los dos archivos de Excel (programa y reparaciones).
 * Se puede repetir: lo ya cargado no se duplica. No mueve inventario ni envía avisos.
 *
 * La hoja "Validaciones" es la lista maestra: aporta los equipos que no tienen movimientos.
 *
 * Supuestos: las placas del programa son mulas; si una placa cambia de tipo o de empresa vale el
 * registro más reciente; "Supply Truck" es equipo liviano; sin empresa conocida, PTYSS; Truck Park
 * es el taller propio y Cardoze & Lindo queda anotado en la orden.
 */
class ImportHistory
{
    private const string PREVENTIVE_SERVICE = 'Mantenimiento preventivo';

    private const array CATEGORIES = [
        'cabezal' => AssetCategoryEnum::Tractor,
        'truck' => AssetCategoryEnum::Tractor,
        'chassis' => AssetCategoryEnum::Chassis,
        'genset' => AssetCategoryEnum::Generator,
        'light equipment' => AssetCategoryEnum::Light,
        'supply truck' => AssetCategoryEnum::Light,
    ];

    /** @var list<string> */
    private array $rejected = [];

    /** @var array<string, Vehicle> */
    private array $vehicles = [];

    /** @var array<string, Item> */
    private array $items = [];

    /** @var array<string, int> */
    private array $orderByRepair = [];

    private User $mechanic;

    private Workshop $workshop;

    public function __construct(private MaintenanceSchedule $schedule, private CalculateIndicators $indicators) {}

    /** @return array{vehicles: int, orders: int, parts: int, rejected: list<string>} */
    public function handle(string $programPath, string $repairsPath, User $user): array
    {
        $this->rejected = $this->vehicles = $this->items = $this->orderByRepair = [];

        $program = $this->sheet($programPath, 'CONTROL', 'program');
        $repairs = $this->sheet($repairsPath, 'REPARACION PTYSS', 'repairs');
        $details = $this->sheet($repairsPath, 'Mantenimiento', 'repairs');
        $master = $this->sheet($repairsPath, 'Validaciones', 'repairs');

        DB::transaction(function () use ($program, $repairs, $details, $master, $user): void {
            $this->mechanic = User::firstOrCreate(['email' => 'historico@fleetcar.local'], ['name' => 'Histórico', 'active' => false, 'is_internal' => true]);
            $this->workshop = Workshop::firstOrCreate(['name' => 'Truck Park'], ['radius_meters' => 200, 'tolerance_meters' => 50, 'requires_location' => false]);
            $user->workshops()->syncWithoutDetaching([$this->workshop->id]);

            $job = fn (string $name): JobType => JobType::firstOrCreate(['name' => $name], ['flat_rate' => 0, 'job_category_id' => JobCategory::general()->id]);
            $service = $job(self::PREVENTIVE_SERVICE);
            $preventive = $job('Trabajo preventivo');
            $corrective = $job('Reparación correctiva');

            // Antes que los vehículos, para que las mulas hereden el plan al crearse.
            // Chasis y livianos: solo por días (180 y 90), según lo que muestra el archivo.
            $plans = [
                [AssetCategoryEnum::Tractor, 60, 5000],
                [AssetCategoryEnum::Chassis, 180, null],
                [AssetCategoryEnum::Light, 90, null],
            ];
            $templates = collect($plans)->map(fn (array $plan): MaintenancePlan => MaintenancePlan::firstOrCreate(['category' => $plan[0]->value, 'job_type_id' => $service->id], ['interval_days' => $plan[1], 'interval_meter' => $plan[2], 'active' => true]));

            $this->loadVehicles($program, $repairs, $details, $master);
            // Los equipos que ya existían también heredan las plantillas.
            $templates->each(fn (MaintenancePlan $template) => $this->schedule->syncTemplate($template));
            $this->loadRepairs($repairs, $preventive, $corrective);
            $lastService = $this->loadProgram($program, $service, $corrective);
            $this->loadParts($details);
            $this->loadReadings($program);
            $this->updatePlans($service, $this->lastMaintenance($repairs) + $lastService);
        });

        $this->recalculateIndicators();

        return [
            'vehicles' => count($this->vehicles),
            'orders' => ServiceOrder::whereRelation('serviceRequest', 'is_retroactive', true)->count(),
            'parts' => HistoricalPartUsage::count(),
            'rejected' => $this->rejected,
        ];
    }

    /**
     * @param  string  $field  campo del formulario al que se asigna el error
     * @return Collection<int, array<string, mixed>> filas indexadas por número, con el encabezado como clave
     */
    private function sheet(string $path, string $name, string $field): Collection
    {
        $rows = collect();

        try {
            $reader = new Reader;
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() !== $name) {
                    continue;
                }

                $header = null;

                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = array_map(fn (mixed $value): mixed => is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value)) : $value, $row->toArray());

                    if ($header === null) {
                        $header = array_map(fn (mixed $value): string => mb_strtoupper((string) $value), $values);

                        continue;
                    }

                    $assoc = [];

                    foreach ($header as $index => $title) {
                        $title === '' || $assoc[$title] = $values[$index] ?? '';
                    }

                    if (array_filter($assoc, fn (mixed $value): bool => $value !== '') !== []) {
                        $rows->put($number, $assoc);
                    }
                }
            }

            $reader->close();
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([$field => __('The file is not a valid Excel workbook.')]);
        }

        throw_if($rows->isEmpty(), ValidationException::withMessages([$field => __('The sheet ":name" is missing or empty.', ['name' => $name])]));

        return $rows;
    }
    /** Busca la columna por el comienzo de su título. */
    private function value(array $row, string $column): mixed
    {
        return collect($row)->first(fn (mixed $value, string $title): bool => str_starts_with($title, $column), '');
    }

    private function plate(mixed $value): ?string
    {
        $plate = mb_strtoupper(preg_replace('/\s+/', '', (string) $value));

        return preg_match('/[A-Z0-9]/', $plate) === 1 && $plate !== 'N/A' && mb_strlen($plate) <= 15 ? $plate : null;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        $day = match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_numeric($value) && $value > 30000 => CarbonImmutable::create(1899, 12, 30)->addDays((int) $value)->toDateString(),
            default => null,
        };

        return $day === null || $day > today()->toDateString() ? null : CarbonImmutable::parse("{$day} 12:00", 'America/Bogota')->utc();
    }

    /** "5,746,00", "2.942.5", "14,103 hrs" o "326,843 km" como número entero. */
    private function reading(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            return $value > 0 ? (int) $value : null;
        }

        $text = preg_replace('/[^0-9.,]/', '', (string) $value);
        $text = preg_replace('/[.,]\d{1,2}$/', '', $text);
        $number = (int) str_replace(['.', ','], '', $text);

        // "999999" o "88888888" son relleno, no una lectura.
        return $number > 0 && preg_match('/^(\d)\1{4,}$/', (string) $number) !== 1 ? $number : null;
    }

    private function company(string $name): Company
    {
        $company = Company::firstOrCreate(['name' => mb_strtoupper($name) ?: 'PTYSS']);
        $company->workshops()->syncWithoutDetaching([$this->workshop->id]);

        return $company;
    }

    private function loadVehicles(Collection $program, Collection $repairs, Collection $details, Collection $master): void
    {
        $info = [];

        // Ordenado por fecha: lo más reciente manda.
        foreach ($repairs->sortBy(fn (array $row) => $this->date($this->value($row, 'FECHA'))) as $row) {
            if ($plate = $this->plate($this->value($row, 'PLACA'))) {
                $info[$plate]['category'] = self::CATEGORIES[mb_strtolower($this->value($row, 'EQUIPO'))] ?? $info[$plate]['category'] ?? null;
                $info[$plate]['chassis'] = (string) $this->value($row, 'CHASIS') ?: ($info[$plate]['chassis'] ?? null);
                $engine = (string) $this->value($row, 'TIPO DE MOTOR');
                $info[$plate]['engine'] = ! in_array($engine, ['', '-'], true) ? $engine : ($info[$plate]['engine'] ?? null);
            }
        }

        foreach ($details->sortBy(fn (array $row) => $this->date($this->value($row, 'FECHA'))) as $row) {
            if ($plate = $this->plate($this->value($row, 'PLACA'))) {
                $info[$plate]['category'] ??= self::CATEGORIES[mb_strtolower($this->value($row, 'EQUIPO'))] ?? null;
                $info[$plate]['company'] = (string) $this->value($row, 'EMPRESA') ?: ($info[$plate]['company'] ?? null);
            }
        }

        foreach ($program as $row) {
            if ($plate = $this->plate($this->value($row, 'PLACA'))) {
                $info[$plate]['category'] = AssetCategoryEnum::Tractor;
            }
        }

        // Lista maestra: columnas "EMPRESA|Tipo". Completa lo que los movimientos no traen.
        foreach ($master as $row) {
            foreach ($row as $title => $value) {
                if (! str_contains($title, '|') || ! $plate = $this->plate($value)) {
                    continue;
                }

                [$company, $type] = explode('|', mb_strtolower($title), 2);
                $info[$plate]['category'] ??= self::CATEGORIES[$type] ?? null;
                $info[$plate]['company'] ??= $company;
            }
        }

        foreach ($info as $plate => $data) {
            $category = $data['category'] ?? null;
            $chassis = $data['chassis'] ?? null;
            $engine = isset($data['engine']) ? $this->engine($data['engine']) : null;

            $vehicle = $this->vehicles[$plate] = Vehicle::firstOrCreate(['plate' => (string) $plate], [
                'company_id' => $this->company($data['company'] ?? 'PTYSS')->id,
                'category' => $category,
                'meter_type' => $category?->defaultMeter() ?? MeterTypeEnum::Km,
                'current_km' => 0,
            ]);

            // Las cargas anteriores dejaban chasis y motor escritos en la descripción.
            $written = collect([$chassis ? "Chasis N° {$chassis}" : null, $data['engine'] ?? null])->filter()->implode(' · ');
            $vehicle->fill([
                'chassis_number' => $vehicle->chassis_number ?? ($chassis ? mb_substr($chassis, 0, 20) : null),
                'engine_type_id' => $vehicle->engine_type_id ?? $engine?->id,
                'description' => $vehicle->description === $written ? null : $vehicle->description,
            ])->save();
        }
    }

    private function engine(string $name): EngineType
    {
        $name = str($name)->lower()->limit(57)->ucfirst()->value();

        return EngineType::findByName($name) ?? EngineType::create(['name' => $name]);
    }

    /** Crea la orden histórica si no existía y devuelve su id. */
    private function order(string $ref, Vehicle $vehicle, CarbonImmutable $at, ServiceRequestTypeEnum $type, JobType $job, string $notes, int $mileage = 0): int
    {
        $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, "history:{$ref}")->toString();

        if ($existing = ServiceOrder::where('uuid', $uuid)->value('id')) {
            return $existing;
        }

        $request = $vehicle->serviceRequests()->create([
            'mechanic_id' => $this->mechanic->id,
            'type' => $type,
            'mileage' => $mileage,
            'under_warranty' => false,
            'date' => $at,
            'is_retroactive' => true,
            'recorded_by_id' => $this->mechanic->id,
        ]);
        $order = $request->serviceOrder()->create([
            'uuid' => $uuid,
            'company_id' => $vehicle->company_id,
            'workshop_id' => $this->workshop->id,
            'status' => ServiceOrderStatusEnum::Closed,
            'total_cost' => 0,
            'started_at' => $at,
            'finished_at' => $at,
            'notes' => $notes ?: null,
        ]);
        $order->labors()->create(['job_type_id' => $job->id, 'applied_rate' => 0]);

        return $order->id;
    }

    private function loadRepairs(Collection $repairs, JobType $preventive, JobType $corrective): void
    {
        $seen = [];

        foreach ($repairs as $number => $row) {
            $id = (string) $this->value($row, 'REPAIRID');
            $vehicle = $this->vehicles[$this->plate($this->value($row, 'PLACA'))] ?? null;
            $at = $this->date($this->value($row, 'FECHA'));

            if (! $vehicle || ! $at || $id === '') {
                $this->rejected[] = "Reparación fila {$number} ({$id}): sin placa o fecha válida.";

                continue;
            }

            $seen[$id] = ($seen[$id] ?? 0) + 1;
            $isPreventive = str_starts_with(mb_strtolower($this->value($row, 'TIPO DE MANTENIMIENTO')), 'prev');
            $orderId = $this->order(
                "repair:{$id}".($seen[$id] > 1 ? "#{$seen[$id]}" : ''),
                $vehicle, $at,
                $isPreventive ? ServiceRequestTypeEnum::Preventive : ServiceRequestTypeEnum::Corrective,
                $isPreventive ? $preventive : $corrective,
                (string) $this->value($row, 'DETALLE'),
            );
            $this->orderByRepair[$id] ??= $orderId;
        }
    }

    /**
     * Lo ejecutado del programa. Si ese día ya hay una reparación de la placa, se completa esa orden.
     *
     * @return array<int, array{at: CarbonImmutable, mileage: int}> último mantenimiento por vehículo
     */
    private function loadProgram(Collection $program, JobType $service, JobType $corrective): array
    {
        $last = [];

        foreach ($program->sortBy(fn (array $row) => $this->date($this->value($row, 'FECHA DE EJECUCION'))) as $row) {
            $vehicle = $this->vehicles[$this->plate($this->value($row, 'PLACA'))] ?? null;
            $at = $this->date($this->value($row, 'FECHA DE EJECUCION'));

            // Sin fecha de ejecución es una programación pendiente: la cubre el plan.
            if (! $vehicle || ! $at) {
                continue;
            }

            $isService = str_starts_with(mb_strtoupper($this->value($row, 'TIPO DE ACTIVIDAD')), 'MANTENIMIENTO');
            $mileage = $this->reading($this->value($row, 'KILOMETRAJE')) ?? 0;
            $notes = collect(['Sitio: '.$this->value($row, 'SITIO'), (string) $this->value($row, 'COMENTARIOS')])->filter()->implode('. ');
            $job = $isService ? $service : $corrective;

            $order = ServiceOrder::with('serviceRequest')
                ->whereHas('serviceRequest', fn ($query) => $query->where('vehicle_id', $vehicle->id)->where('is_retroactive', true)->whereDate('date', $at->toDateString()))
                ->first();

            if ($order) {
                if (! str_contains((string) $order->notes, $notes)) {
                    $order->update(['notes' => trim($order->notes."\n".$notes)]);
                }

                $order->labors()->firstOrCreate(['job_type_id' => $job->id], ['applied_rate' => 0]);
                $mileage > 0 && $order->serviceRequest->update(['mileage' => $mileage]);
            } else {
                $this->order("program:{$this->value($row, 'ID')}", $vehicle, $at, $isService ? ServiceRequestTypeEnum::Preventive : ServiceRequestTypeEnum::Corrective, $job, $notes, $mileage);
            }

            if ($isService) {
                $last[$vehicle->id] = ['at' => $at, 'mileage' => $mileage ?: ($last[$vehicle->id]['mileage'] ?? 0)];
            }
        }

        return $last;
    }

    /** Une variantes como "LLanta", "llantas" y "Llanta". */
    private function item(string $name): Item
    {
        $key = collect(explode(' ', str($name)->lower()->ascii()->squish()->value()))
            ->map(fn (string $word): string => strlen($word) > 3 ? rtrim($word, 's') : $word)->implode(' ');

        return $this->items[$key] ??= Item::firstOrCreate(['name' => str($name)->lower()->squish()->limit(147)->ucfirst()->value()], [
            'type' => preg_match('/aceite|grasa|refrigerante|coolant|liquido/', $key) === 1 ? ItemTypeEnum::Supply : ItemTypeEnum::Part,
            'unit' => 'unidad',
            'is_high_rotation' => preg_match('/llanta|muelle|pulmon|aceite|correa|banda/', $key) === 1,
        ]);
    }

    private function loadParts(Collection $details): void
    {
        $occurrences = [];

        foreach ($details as $number => $row) {
            $name = (string) $this->value($row, 'INSUMOS');
            $quantity = (float) $this->value($row, 'CANTIDAD');

            if (in_array(mb_strtoupper($name), ['', '-', 'N/A', 'NA'], true) || $quantity <= 0) {
                continue;
            }

            $vehicle = $this->vehicles[$this->plate($this->value($row, 'PLACA'))] ?? null;
            $at = $this->date($this->value($row, 'FECHA'));

            if (! $vehicle || ! $at) {
                $this->rejected[] = "Repuesto fila {$number} ({$name}): sin placa o fecha válida.";

                continue;
            }

            $key = "{$this->value($row, 'ID')}|{$vehicle->plate}|{$at->toDateString()}|".mb_strtolower($name);
            $occurrences[$key] = ($occurrences[$key] ?? 0) + 1;

            HistoricalPartUsage::firstOrCreate(['source_ref' => md5("{$key}|{$occurrences[$key]}")], [
                'vehicle_id' => $vehicle->id,
                'item_id' => $this->item($name)->id,
                'service_order_id' => $this->orderByRepair[(string) $this->value($row, 'ID')] ?? null,
                'quantity' => $quantity,
                'used_on' => $at->setTimezone('America/Bogota')->toDateString(),
            ]);
        }
    }

    /** Solo entran lecturas coherentes: no menores que la anterior ni mayores que la siguiente. */
    private function loadReadings(Collection $program): void
    {
        $byPlate = $program->map(fn (array $row): array => [
            'plate' => $this->plate($this->value($row, 'PLACA')),
            'at' => $this->date($this->value($row, 'FECHA DE EJECUCION')),
            'km' => $this->reading($this->value($row, 'KILOMETRAJE')),
        ])->filter(fn (array $row): bool => $row['plate'] && $row['at'] && $row['km'])->sortBy('at')->groupBy('plate');

        foreach ($byPlate as $plate => $rows) {
            $vehicle = $this->vehicles[$plate];
            $rows = $rows->values();
            $accepted = collect();

            foreach ($rows as $index => $row) {
                $next = $rows->get($index + 1)['km'] ?? null;

                if ($row['km'] < ($accepted->last()['km'] ?? 0) || ($next !== null && $row['km'] > $next)) {
                    $this->rejected[] = "Lectura de {$plate} el {$row['at']->toDateString()} ({$row['km']}): no encaja con las vecinas.";

                    continue;
                }

                $accepted->push($row);
                $vehicle->odometerReadings()->firstOrCreate(['date' => $row['at'], 'km' => $row['km']], [
                    'user_id' => $this->mechanic->id,
                    'disk' => config('filesystems.uploads_disk'),
                    'status' => OdometerReadingStatusEnum::Valid,
                ]);
            }

            if ($accepted->isEmpty()) {
                continue;
            }

            $days = $accepted->first()['at']->diffInDays($accepted->last()['at'], true);
            $distance = $accepted->last()['km'] - $accepted->first()['km'];
            $vehicle->update([
                'current_km' => max($vehicle->current_km, $accepted->last()['km']),
                'average_daily_km' => $days >= 1 && $distance > 0 ? round($distance / $days, 2) : $vehicle->average_daily_km,
            ]);
        }
    }

    /**
     * "Último mantenimiento" del archivo de reparaciones para chasis y livianos (los cabezales salen del programa).
     *
     * @return array<int, array{at: CarbonImmutable, mileage: int}>
     */
    private function lastMaintenance(Collection $repairs): array
    {
        $last = [];

        foreach ($repairs as $row) {
            $vehicle = $this->vehicles[$this->plate($this->value($row, 'PLACA'))] ?? null;
            $value = $this->value($row, 'ULTIMO MANTENIMIENTO');
            // Algunas fechas vienen como texto día/mes/año.
            $at = $this->date(is_string($value) && preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $day) === 1 ? new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $day[3], $day[2], $day[1])) : $value);

            if ($vehicle && $at && $vehicle->category !== AssetCategoryEnum::Tractor && $at->gt($last[$vehicle->id]['at'] ?? CarbonImmutable::create(2000))) {
                $last[$vehicle->id] = ['at' => $at, 'mileage' => 0];
            }
        }

        return $last;
    }

    /** @param  array<int, array{at: CarbonImmutable, mileage: int}>  $lastService */
    private function updatePlans(JobType $service, array $lastService): void
    {
        MaintenancePlan::where('job_type_id', $service->id)->whereNotNull('vehicle_id')->get()
            ->each(function (MaintenancePlan $plan) use ($lastService): void {
                $last = $lastService[$plan->vehicle_id] ?? null;

                if ($last === null || $plan->serviceRequests()->where('is_retroactive', false)->exists()) {
                    return;
                }

                $plan->update(['last_done_on' => $last['at']->toDateString(), 'last_done_meter' => $last['mileage'] ?: $plan->vehicle->current_km]);
                $this->schedule->refresh($plan);
                $this->schedule->silenceOverdue($plan);
            });
    }

    private function recalculateIndicators(): void
    {
        ServiceOrder::whereNotNull('finished_at')->get()
            ->map(fn (ServiceOrder $order): string => $order->finished_at->format('Y-m'))->unique()
            ->each(fn (string $month) => $this->indicators->handle(CarbonImmutable::createFromFormat('!Y-m', $month), notify: false));
    }
}
