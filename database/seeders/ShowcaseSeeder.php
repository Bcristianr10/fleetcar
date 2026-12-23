<?php

namespace Database\Seeders;

use App\Actions\CalculateIndicators;
use App\Actions\CreateStockTransfer;
use App\Actions\FieldControlActions;
use App\Actions\OdometerActions;
use App\Actions\PurchaseOrderActions;
use App\Actions\RegisterGoodsReceipt;
use App\Actions\ServiceActions;
use App\Actions\TaskActions;
use App\Actions\TriggerAlerts;
use App\Actions\VoidActions;
use App\Enums\ChecklistResultEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\LocationActionEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Enums\PartPositionEnum;
use App\Enums\PauseReasonEnum;
use App\Enums\RolesEnum;
use App\Models\Batch;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Item;
use App\Models\JobType;
use App\Models\OfflineOperation;
use App\Models\PurchaseOrder;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLabor;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Datos de muestra de todo el sistema, creados con las mismas acciones que usa la aplicación.
 * No lo llama DatabaseSeeder: solo corre con la migración de database/migrations/demo.
 */
class ShowcaseSeeder extends Seeder
{
    private const string MARKER = 'Transportes Demo Andinos';

    private Carbon $today;

    private User $office;

    private User $approver;

    private User $mechanic;

    /** @var Collection<int, Company> */
    private Collection $companies;

    /** @var Collection<int, Workshop> */
    private Collection $workshops;

    /** @var Collection<string, Item> */
    private Collection $items;

    /** @var Collection<int, Supplier> */
    private Collection $suppliers;

    /** @var Collection<int, Vehicle> */
    private Collection $vehicles;

    public function run(): void
    {
        if (Company::where('name', self::MARKER)->exists()) {
            return;
        }

        $this->call([RolesAndPermissionsSeeder::class, SystemSettingSeeder::class, CatalogSeeder::class]);

        // Los datos de muestra no envían correos ni notificaciones a los dispositivos.
        config(['queue.default' => 'discard', 'queue.connections.discard' => ['driver' => 'null'], 'services.webpush.private_key' => null]);
        app()->setLocale('es');
        $this->today = now()->startOfDay()->addHours(14);

        try {
            DB::transaction(function (): void {
                $this->at(200);
                $this->catalogs();
                $this->purchases();
                $this->history();
                $this->currentWork();
                Carbon::setTestNow();

                foreach (range(0, 6) as $month) {
                    app(CalculateIndicators::class)->handle(CarbonImmutable::now()->startOfMonth()->subMonths($month));
                }

                app(TriggerAlerts::class)->handle();
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Sitúa el reloj en un día pasado. */
    private function at(int $daysAgo, int $minutes = 0): Carbon
    {
        Carbon::setTestNow($this->today->copy()->subDays($daysAgo)->addMinutes($minutes));

        return now();
    }

    private function user(RolesEnum $role, string $name): User
    {
        return User::where('active', true)->whereHas('roles', fn ($query) => $query->where('name', $role->value))->first()
            ?? tap(User::firstOrCreate(['email' => "demo.{$role->value}@example.com"], ['name' => $name, 'is_internal' => true, 'locale' => 'es']))
                ->assignRole($role->value);
    }

    private function catalogs(): void
    {
        $this->office = $this->user(RolesEnum::Office, 'Laura Oficina (demo)');
        $this->approver = $this->user(RolesEnum::Approver, 'Andrés Aprobador (demo)');
        $this->mechanic = $this->user(RolesEnum::Mechanic, 'Miguel Mecánico (demo)');

        $this->companies = collect([self::MARKER, 'Carga Demo del Norte'])->map(fn (string $name) => Company::create(['name' => $name, 'active' => true]));
        $this->workshops = collect([['Taller Demo Fontibón', 4.678600, -74.141200], ['Taller Demo Soacha', 4.587000, -74.221000]])
            ->map(fn (array $row) => Workshop::create([
                'name' => $row[0], 'latitude' => $row[1], 'longitude' => $row[2],
                'radius_meters' => 150, 'tolerance_meters' => 50, 'requires_location' => true, 'active' => true,
            ]));
        $this->companies->each(fn (Company $company) => $company->workshops()->attach($this->workshops));

        User::whereHas('roles', fn ($query) => $query->where('name', RolesEnum::Admin->value))->get()->push($this->mechanic)
            ->each(fn (User $user) => $user->workshops()->syncWithoutDetaching($this->workshops->pluck('id')));

        $this->items = collect([
            'oil' => ['Aceite 15W40', ItemTypeEnum::Supply, 'liter', null, null],
            'coolant' => ['Refrigerante', ItemTypeEnum::Supply, 'liter', null, null],
            'grease' => ['Grasa multiusos', ItemTypeEnum::Supply, 'kg', null, null],
            'filter' => ['Filtro de aceite', ItemTypeEnum::Part, 'unit', 10000, 180],
            'pads' => ['Pastillas de freno', ItemTypeEnum::Part, 'unit', 40000, 365],
            'tire' => ['Llanta 295/80 R22.5', ItemTypeEnum::Part, 'unit', 80000, null],
            'battery' => ['Batería 12V', ItemTypeEnum::Part, 'unit', null, 540],
        ])->map(fn (array $row) => Item::create([
            'name' => "{$row[0]} (demo)", 'type' => $row[1], 'unit' => $row[2], 'lifespan_km' => $row[3], 'lifespan_days' => $row[4],
            'warning_km' => $row[3] ? 2000 : null, 'warning_days' => $row[4] ? 15 : null,
        ]));

        $this->suppliers = collect(['Lubricantes Demo SAS', 'Repuestos Demo Ltda', 'Llantas Demo SA'])
            ->map(function (string $name): Supplier {
                $supplier = Supplier::create(['name' => $name, 'active' => true]);
                $supplier->items()->attach($this->items->pluck('id'));

                return $supplier;
            });

        $rates = ['Oil change' => 80000, 'Brake service' => 180000, 'Tire rotation' => 60000, 'General inspection' => 120000];
        JobType::all()->each(fn (JobType $jobType) => (float) $jobType->flat_rate === 0.0 && isset($rates[$jobType->name])
            ? $jobType->update(['flat_rate' => $rates[$jobType->name]])
            : null);

        // Placa, empresa, km, fin de garantía en días desde hoy y km límite.
        $this->vehicles = collect([
            ['DEM101', 0, 82000, null, null], ['DEM102', 0, 145000, null, null], ['DEM103', 0, 61000, null, null],
            ['DEM104', 0, 12000, 400, 100000], ['DEM105', 0, 98000, null, null], ['DEM201', 1, 203000, null, null],
            ['DEM202', 1, 54000, null, null], ['DEM203', 1, 39500, 20, 40000], ['DEM204', 1, 117000, null, null],
            ['DEM205', 1, 73000, null, null],
        ])->map(fn (array $row) => Vehicle::create([
            'plate' => $row[0], 'company_id' => $this->companies[$row[1]]->id, 'current_km' => $row[2], 'average_daily_km' => 120,
            'warranty_until_date' => $row[3] ? $this->today->copy()->addDays($row[3]) : null, 'warranty_until_km' => $row[4],
        ]));
    }

    private function order(Supplier $supplier, Company $company, Workshop $workshop, array $lines): PurchaseOrder
    {
        return app(PurchaseOrderActions::class)->save([
            'supplier_id' => $supplier->id,
            'company_id' => $company->id,
            'workshop_id' => $workshop->id,
            'lines' => collect($lines)->map(fn (array $line, string $key): array => [
                'item_id' => $this->items[$key]->id, 'ordered_quantity' => $line[0], 'estimated_cost' => $line[1],
            ])->values()->all(),
        ], $this->office);
    }

    private function receive(PurchaseOrder $order, float $fraction = 1): void
    {
        app(PurchaseOrderActions::class)->approve($order, $this->approver);
        app(RegisterGoodsReceipt::class)->handle($order->fresh(), $order->purchaseOrderLines()->get()->mapWithKeys(fn ($line): array => [$line->id => [
            'quantity' => number_format((float) $line->ordered_quantity * $fraction, 3, '.', ''),
            'actual_unit_cost' => $line->estimated_cost,
        ]])->all(), $this->office);
    }

    /** Existencias en cada taller y una orden en cada estado. */
    private function purchases(): void
    {
        foreach ($this->companies as $company) {
            foreach ($this->workshops as $workshop) {
                $this->receive($this->order($this->suppliers[0], $company, $workshop, ['oil' => [200, 28000], 'coolant' => [80, 19000], 'grease' => [30, 22000]]));
                $this->receive($this->order($this->suppliers[1], $company, $workshop, ['filter' => [30, 45000], 'pads' => [24, 160000], 'tire' => [12, 1450000], 'battery' => [6, 520000]]));
            }
        }

        [$company, $workshop] = [$this->companies[0], $this->workshops[0]];
        $this->at(20);
        $this->receive($this->order($this->suppliers[0], $company, $workshop, ['coolant' => [40, 21000]]), 1);
        $this->at(8);
        $this->receive($this->order($this->suppliers[2], $company, $workshop, ['tire' => [8, 1500000]]), 0.5);

        $this->at(5);
        app(PurchaseOrderActions::class)->approve($this->order($this->suppliers[1], $company, $workshop, ['pads' => [10, 165000]]), $this->approver);
        app(PurchaseOrderActions::class)->reject($this->order($this->suppliers[2], $company, $workshop, ['tire' => [20, 1900000]]), 'Precio por encima del acordado.');
        app(PurchaseOrderActions::class)->cancel($this->order($this->suppliers[0], $company, $workshop, ['grease' => [10, 23000]]));
        $this->order($this->suppliers[1], $this->companies[1], $this->workshops[1], ['battery' => [4, 540000], 'filter' => [20, 46000]]);

        $this->at(3);
        app(CreateStockTransfer::class)->handle($workshop->id, $this->workshops[1]->id, [
            ['batch_id' => $this->batch('oil', $workshop, $company), 'company_id' => $company->id, 'quantity' => '20.000'],
        ], $this->office);
    }

    private function batch(string $item, Workshop $workshop, Company $company): int
    {
        return Batch::whereHas('purchaseOrderLine', fn ($query) => $query->where('item_id', $this->items[$item]->id))
            ->whereHas('stocks', fn ($query) => $query->where(['workshop_id' => $workshop->id, 'company_id' => $company->id])->where('available_quantity', '>', 0))
            ->orderBy('id')->value('id');
    }

    /** Servicios cerrados repartidos en los últimos seis meses. */
    private function history(): void
    {
        $plans = [
            [170, 0, ['Oil change'], ['oil' => 30, 'filter' => 1]], [150, 5, ['Brake service'], ['pads' => 4]],
            [130, 1, ['Oil change'], ['oil' => 32, 'filter' => 1]], [115, 8, ['General inspection'], ['coolant' => 10]],
            [95, 2, ['Tire rotation'], ['tire' => 2]], [80, 6, ['Oil change'], ['oil' => 28, 'filter' => 1]],
            [66, 0, ['Brake service'], ['pads' => 4]], [48, 9, ['General inspection', 'Oil change'], ['oil' => 30, 'grease' => 2]],
            [33, 5, ['Brake service'], ['pads' => 4]], [18, 1, ['Tire rotation'], ['tire' => 2]], [6, 8, ['Oil change'], ['oil' => 30, 'filter' => 1]],
        ];

        foreach ($plans as $index => [$daysAgo, $vehicle, $jobs, $materials]) {
            $order = $this->open($vehicle, $daysAgo, $jobs);
            $this->work($order, $daysAgo, $materials, pause: $index % 3 === 0, outside: $index === 7);
            $this->finish($order, $daysAgo, close: true);
        }
    }

    private function open(int $vehicle, int $daysAgo, array $jobs): ServiceOrder
    {
        $vehicle = $this->vehicles[$vehicle]->fresh();
        $at = $this->at($daysAgo);
        $km = max(1000, $vehicle->current_km - $daysAgo * 90);
        // El historial se registra de más antiguo a más reciente: el km nunca retrocede.
        $km = $vehicle->odometerReadings()->exists() ? $vehicle->current_km + 900 : $km;
        $vehicle->odometerReadings()->exists() || $vehicle->update(['current_km' => $km]);

        $order = app(ServiceActions::class)->createOrder([
            'vehicle_id' => $vehicle->id,
            'workshop_id' => $this->workshops[$vehicle->company_id === $this->companies[0]->id ? 0 : 1]->id,
            'job_type_ids' => JobType::whereIn('name', $jobs)->pluck('id')->all(),
            'type' => $daysAgo % 2 === 0 ? 'PREVENTIVE' : 'CORRECTIVE',
            'km' => $km,
        ], $this->mechanic, $at, (string) Str::uuid());

        app(OdometerActions::class)->record(
            ['vehicle_id' => $vehicle->id, 'km' => $km, 'image' => $this->image()],
            $this->mechanic->id, $at, $order->service_request_id,
        );

        return $order;
    }

    private function checklist(ServiceOrder $order, CheckStageEnum $stage): void
    {
        $template = ChecklistTemplate::with('templateItems')->where(['stage' => $stage, 'active' => true])->first();

        if (! $template) {
            return;
        }

        app(FieldControlActions::class)->checklist($order, $this->mechanic, now(), [
            'template_id' => $template->id,
            'answers' => $template->templateItems->map(fn ($item): array => ['item_id' => $item->id, 'result' => ChecklistResultEnum::Ok->value])->all(),
        ]);
    }

    private function locate(ServiceOrder $order, LocationActionEnum $action, bool $outside = false): void
    {
        $workshop = $order->workshop;
        app(FieldControlActions::class)->location($order, $this->mechanic, now(), $action, ['location' => [
            'latitude' => (float) $workshop->latitude + ($outside ? 0.01 : 0.0003),
            'longitude' => (float) $workshop->longitude + 0.0002,
            'accuracy' => 12,
        ], 'comment' => $outside ? 'Atención en carretera.' : null]);
    }

    private function work(ServiceOrder $order, int $daysAgo, array $materials, bool $pause = false, bool $outside = false): void
    {
        $service = app(ServiceActions::class);
        $this->at($daysAgo, 10);
        $this->checklist($order, CheckStageEnum::CheckIn);
        $service->start($order, now());
        $this->locate($order, LocationActionEnum::Start, $outside);

        if ($pause) {
            $this->at($daysAgo, 40);
            $service->pause($order, now(), ['reason' => PauseReasonEnum::WaitingForParts->value]);
            $this->locate($order, LocationActionEnum::Pause);
            $this->at($daysAgo, 65);
            $service->resume($order, now());
            $this->locate($order, LocationActionEnum::Resume);
        }

        $this->at($daysAgo, 70);

        foreach ($materials as $item => $quantity) {
            $service->issueMaterial($order, now(), [
                'batch_id' => $this->batch($item, $order->workshop, $order->company),
                'quantity' => $quantity,
                'position' => match ($item) {
                    'pads' => PartPositionEnum::FrontAxle->value,
                    'tire' => PartPositionEnum::FrontLeft->value,
                    'filter' => PartPositionEnum::Engine->value,
                    default => null,
                },
            ]);
        }
    }

    private function finish(ServiceOrder $order, int $daysAgo, bool $close): void
    {
        $service = app(ServiceActions::class);
        $control = app(FieldControlActions::class);
        $tasks = app(TaskActions::class);
        $this->at($daysAgo, 100);
        $order->labors()->get()->each(function (ServiceOrderLabor $labor) use ($tasks, $order): void {
            $tasks->start($order, $order->serviceRequest->mechanic, now(), ['labor_id' => $labor->id]);
            $tasks->complete($order, $order->serviceRequest->mechanic, now(), ['labor_id' => $labor->id]);
        });
        $this->at($daysAgo, 130);
        $service->finish($order, now());
        $this->locate($order, LocationActionEnum::Finish);

        if (! $close) {
            return;
        }

        $this->checklist($order, CheckStageEnum::CheckOut);
        $control->evidence($order, now(), ['type' => 'AFTER', 'image' => $this->image()]);
        $control->evidence($order, now(), ['type' => 'AFTER', 'image' => $this->image()]);
        $control->signature($order, now(), ['stage' => CheckStageEnum::CheckOut->value, 'signer_name' => 'Carlos Conductor', 'image' => $this->image()]);
        $service->close($order, now(), [], $order->serviceRequest->mechanic);
        $service->approve($order, $this->approver, now());
    }

    /** Trabajo en curso y pendientes de aprobación. */
    private function currentWork(): void
    {
        $service = app(ServiceActions::class);
        $voids = app(VoidActions::class);

        // En curso, con un gasto pendiente y otro aprobado.
        $inProgress = $this->open(2, 1, ['Brake service']);
        $this->work($inProgress, 1, ['pads' => 2]);
        $service->registerExpense($inProgress, $this->mechanic, now(), ['description' => 'Rectificada de campanas', 'amount' => 250000, 'invoice_number' => 'F-1020', 'image' => $this->image()]);
        $service->registerExpense($inProgress, $this->mechanic, now(), ['description' => 'Grúa hasta el taller', 'amount' => 180000]);
        $expense = $inProgress->externalExpenses()->latest('id')->first();

        if ($expense->status === ExpenseStatusEnum::Pending) {
            $expense->update(['status' => ExpenseStatusEnum::Approved, 'resolved_by_id' => $this->approver->id, 'resolved_at' => now()]);
            $inProgress->update(['total_cost' => bcadd($inProgress->total_cost, $expense->amount, 2)]);
        }

        // Pausada, con una solicitud de anulación pendiente.
        $paused = $this->open(3 + 1, 1, ['General inspection']);
        $this->work($paused, 1, ['coolant' => 5]);
        $service->pause($paused, now(), ['reason' => PauseReasonEnum::WaitingForAuthorization->value]);
        $voids->request($paused, $this->mechanic, now(), ['reason' => 'El cliente se llevó el vehículo.']);

        // Anulada con devolución de material.
        $voided = $this->open(6, 4, ['Oil change']);
        $this->work($voided, 4, ['oil' => 10]);
        $voids->request($voided, $this->mechanic, now(), ['reason' => 'Orden creada por error.']);
        $void = $voided->voids()->latest('id')->first();
        $voids->authorize($void, $this->approver, $voids->outstanding($voided)->mapWithKeys(fn ($line): array => [$line->id => 'GOOD'])->all());

        // Trabajo terminado sin cerrar y una orden recién creada.
        $finished = $this->open(8, 0, ['Tire rotation']);
        $this->work($finished, 0, ['grease' => 1]);
        $this->finish($finished, 0, close: false);
        $this->at(0);
        $this->open(9, 0, ['Oil change']);

        // Atención en garantía con su adjunto.
        $warranty = $service->registerWarranty([
            'vehicle_id' => $this->vehicles[3]->id, 'type' => 'CORRECTIVE', 'km' => 12500, 'agency' => 'Concesionario Demo',
            'date' => $this->at(12)->toDateString(), 'cost' => 0, 'details' => 'Cambio de sensor cubierto por garantía.',
        ], $this->mechanic, now());
        $path = "external-services/{$warranty->externalService->id}/demo.png";
        Storage::disk('local')->put($path, base64_decode(Str::after($this->image(), ',')));
        $warranty->externalService->files()->create(['name' => 'orden-agencia.png', 'file_url' => $path, 'date' => now()]);

        // Lectura sospechosa por aprobar y conflicto de sincronización.
        $this->at(0, 30);
        $vehicle = $this->vehicles[5]->fresh();
        app(OdometerActions::class)->record(
            ['vehicle_id' => $vehicle->id, 'km' => $vehicle->current_km + 25000, 'justification' => 'Cambio de tablero.', 'image' => $this->image()],
            $this->mechanic->id, now(),
        );
        OfflineOperation::create([
            'uuid' => (string) Str::uuid(), 'user_id' => $this->mechanic->id, 'type' => 'pause_service',
            'payload' => ['order_uuid' => $inProgress->uuid, 'reason' => PauseReasonEnum::Meal->value],
            'device_date' => now(), 'synced_at' => now(), 'status' => OfflineOperationStatusEnum::Conflict,
            'details' => __('The order status does not allow this action.'),
        ]);
    }

    private function image(): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        }

        $canvas = imagecreatetruecolor(320, 240);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 220, 226, 232));
        imagestring($canvas, 5, 130, 112, 'DEMO', imagecolorallocate($canvas, 60, 70, 80));
        ob_start();
        imagepng($canvas);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }
}
