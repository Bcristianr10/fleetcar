<?php

namespace Database\Seeders;

use App\Actions\CalculateIndicators;
use App\Actions\FieldControlActions;
use App\Actions\MaintenanceSchedule;
use App\Actions\OdometerActions;
use App\Actions\PurchaseOrderActions;
use App\Actions\RegisterGoodsReceipt;
use App\Actions\ServiceActions;
use App\Actions\TaskActions;
use App\Actions\TriggerAlerts;
use App\Actions\VoidActions;
use App\Enums\AssetCategoryEnum;
use App\Enums\ChecklistResultEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\LoanConditionEnum;
use App\Enums\LoanPhotoStageEnum;
use App\Enums\PartPositionEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\RolesEnum;
use App\Models\AssetLoan;
use App\Models\ChecklistTemplate;
use App\Models\Item;
use App\Models\JobType;
use App\Models\LoanChecklistItem;
use App\Models\LoanType;
use App\Models\MaintenancePlan;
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
 * Datos de muestra de lo último que se agregó, sobre los equipos que ya existen: compras con unidad de compra
 * y capas FIFO, varias fotos de factura, compra de emergencia al contado, devolución de material, horómetro con
 * avisos tempranos y préstamos con fotos, lista de revisión y firma. Crea tres usuarios de muestra (oficina,
 * aprobador y mecánico) para que las aprobaciones no las haga la misma persona que las pide.
 */
class FeatureShowcaseSeeder extends Seeder
{
    private const string MARKER = 'Aceite 15W40 (demo)';

    private Carbon $today;

    private User $office;

    private User $approver;

    private User $mechanic;

    private Workshop $workshop;

    /** @var Collection<string, Item> */
    private Collection $items;

    /** @var Collection<string, Supplier> */
    private Collection $suppliers;

    /** @var Collection<int, Vehicle> */
    private Collection $tractors;

    public function run(): void
    {
        if (Item::where('name', self::MARKER)->exists()) {
            return;
        }

        // Sin correos ni notificaciones a los dispositivos.
        config(['queue.default' => 'discard', 'queue.connections.discard' => ['driver' => 'null'], 'services.webpush.private_key' => null]);
        app()->setLocale('es');
        $this->today = now()->startOfDay()->addHours(14);

        try {
            DB::transaction(function (): void {
                $this->at(45);
                $this->people();
                $this->catalog();
                $this->purchases();
                $this->services();
                $this->hours();
                $this->loans();
                Carbon::setTestNow();

                foreach (range(0, 3) as $month) {
                    app(CalculateIndicators::class)->handle(CarbonImmutable::now()->startOfMonth()->subMonths($month));
                }

                app(TriggerAlerts::class)->handle();
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    private function at(int $daysAgo, int $minutes = 0): Carbon
    {
        Carbon::setTestNow($this->today->copy()->subDays($daysAgo)->addMinutes($minutes));

        return now();
    }

    private function user(RolesEnum $role, string $name): User
    {
        return tap(User::firstOrCreate(['email' => "demo.{$role->value}@example.com"], ['name' => $name, 'is_internal' => true, 'locale' => 'es', 'password' => 'password']))
            ->syncRoles($role->value);
    }

    private function people(): void
    {
        $this->office = $this->user(RolesEnum::Office, 'Laura Oficina (demo)');
        $this->approver = $this->user(RolesEnum::Approver, 'Andrés Aprobador (demo)');
        $this->mechanic = $this->user(RolesEnum::Mechanic, 'Miguel Mecánico (demo)');
        $this->workshop = Workshop::where('active', true)->firstOrFail();
        $this->workshop->companies()->syncWithoutDetaching(\App\Models\Company::pluck('id'));
        collect([$this->office, $this->approver, $this->mechanic])->each(fn (User $user) => $user->workshops()->syncWithoutDetaching([$this->workshop->id]));

        // Las mulas de una misma empresa, para que compartan el inventario que se compra a su nombre.
        $tractors = Vehicle::where(['category' => AssetCategoryEnum::Tractor, 'operational_status' => 'OPERATIVE', 'ownership' => 'INTERNAL'])
            ->whereNull('warranty_until_date')->whereNull('warranty_until_km')->orderBy('plate')->get();
        $this->tractors = $tractors->where('company_id', $tractors->first()->company_id)->take(8)->values();
    }

    private function catalog(): void
    {
        // Nombre, tipo, unidad de inventario, unidad de compra, factor, vida útil en km y días.
        $this->items = collect([
            'oil' => [self::MARKER, ItemTypeEnum::Supply, 'liter', 'Caneca', 55, null, null],
            'filter' => ['Filtro de aceite (demo)', ItemTypeEnum::Part, 'unit', 'Caja', 12, 10000, 180],
            'pads' => ['Pastillas de freno (demo)', ItemTypeEnum::Part, 'unit', null, 1, 40000, 365],
            'tire' => ['Llanta 295/80 R22.5 (demo)', ItemTypeEnum::Part, 'unit', null, 1, 80000, null],
            'coolant' => ['Refrigerante (demo)', ItemTypeEnum::Supply, 'liter', 'Galón', 3.785, null, null],
            'grease' => ['Grasa multiusos (demo)', ItemTypeEnum::Supply, 'kg', null, 1, null, null],
        ])->map(fn (array $row) => Item::create([
            'name' => $row[0], 'type' => $row[1], 'unit' => $row[2], 'purchase_unit' => $row[3], 'conversion_factor' => $row[4],
            'lifespan_km' => $row[5], 'lifespan_days' => $row[6], 'warning_km' => $row[5] ? 2000 : null, 'warning_days' => $row[6] ? 15 : null,
        ]));

        $this->suppliers = collect(['credit' => ['Lubricantes Demo SAS', PaymentTermsEnum::Credit], 'parts' => ['Repuestos Demo Ltda', PaymentTermsEnum::Credit], 'cash' => ['Repuestos Express (contado, demo)', PaymentTermsEnum::Cash]])
            ->map(function (array $row): Supplier {
                $supplier = Supplier::create(['name' => $row[0], 'active' => true, 'payment_terms' => $row[1]]);
                $supplier->items()->attach($this->items->pluck('id'));

                return $supplier;
            });

        // Las mulas se programan también por horas de motor: cada 250 h, con aviso 30 h antes.
        MaintenancePlan::whereNull('vehicle_id')->where('category', AssetCategoryEnum::Tractor)->get()->each(function (MaintenancePlan $template): void {
            $template->update(['interval_hours' => 250, 'warn_hours' => 30]);
            app(MaintenanceSchedule::class)->syncTemplate($template);
        });

        // Las mulas del ejemplo venían de un servicio anterior, para que los servicios de muestra puedan cumplir su plan.
        $this->tractors->each(fn (Vehicle $vehicle) => MaintenancePlan::where('vehicle_id', $vehicle->id)->update([
            'last_done_on' => today()->subDays(120)->toDateString(), 'last_done_meter' => $vehicle->current_km, 'last_done_hours' => 0,
        ]));
    }

    /** @param  array<string, array{0: float|int, 1: float|int}>  $lines  repuesto => [cantidad en unidad de compra, costo por unidad de compra] */
    private function order(Supplier $supplier, array $lines, ?User $creator = null): PurchaseOrder
    {
        return app(PurchaseOrderActions::class)->save([
            'supplier_id' => $supplier->id,
            'company_id' => $this->tractors->first()->company_id,
            'workshop_id' => $this->workshop->id,
            'payment_terms' => $supplier->payment_terms,
            'lines' => collect($lines)->map(fn (array $line, string $key): array => [
                'item_id' => $this->items[$key]->id,
                'ordered_quantity' => $line[0],
                'estimated_cost' => $line[1],
                'purchase_unit' => $this->items[$key]->purchase_unit,
                'conversion_factor' => $this->items[$key]->conversion_factor,
                'destination_ref' => 'STOCK',
            ])->values()->all(),
        ], $creator ?? $this->office);
    }

    /** Aprueba y recibe con dos fotos de la factura. */
    private function receive(PurchaseOrder $order): void
    {
        app(PurchaseOrderActions::class)->approve($order, $this->approver);
        $files = collect(range(1, 2))->map(function (int $number) use ($order): array {
            $path = "receipts/{$order->id}/factura-{$number}.png";
            Storage::disk(config('filesystems.uploads_disk'))->put($path, base64_decode(Str::after($this->image(), ',')));

            return ['file_url' => $path, 'disk' => config('filesystems.uploads_disk'), 'original_name' => "factura-{$number}.png"];
        })->all();

        app(RegisterGoodsReceipt::class)->handle($order->fresh(), $order->purchaseOrderLines()->get()->mapWithKeys(fn ($line): array => [$line->id => [
            'quantity' => (string) $line->ordered_quantity, 'actual_unit_cost' => $line->estimated_cost,
        ]])->all(), $this->office, ['reference' => 'FAC-'.(1000 + $order->id), 'invoice_date' => today()], $files);
    }

    /** Dos entradas de aceite y de filtros a distinto precio: el consumo sale primero de la más antigua. */
    private function purchases(): void
    {
        $this->at(40);
        $this->receive($this->order($this->suppliers['credit'], ['oil' => [2, 1400000], 'coolant' => [10, 52000], 'grease' => [20, 22000]]));
        $this->receive($this->order($this->suppliers['parts'], ['filter' => [5, 120000], 'pads' => [24, 165000], 'tire' => [8, 1450000]]));
        $this->at(10);
        $this->receive($this->order($this->suppliers['credit'], ['oil' => [2, 1540000]]));
        $this->receive($this->order($this->suppliers['parts'], ['filter' => [4, 132000]]));

        $this->at(4);
        $this->order($this->suppliers['parts'], ['pads' => [10, 170000]]);
        app(PurchaseOrderActions::class)->reject($this->order($this->suppliers['parts'], ['tire' => [20, 1900000]]), 'Precio por encima del acordado.');
    }

    private function open(Vehicle $vehicle, int $daysAgo, array $jobs, float $hours): ServiceOrder
    {
        $at = $this->at($daysAgo);
        $km = (int) $vehicle->fresh()->current_km + 150;
        $order = app(ServiceActions::class)->createOrder([
            'vehicle_id' => $vehicle->id, 'workshop_id' => $this->workshop->id,
            'job_type_ids' => JobType::whereIn('name', $jobs)->pluck('id')->all(), 'type' => 'PREVENTIVE', 'km' => $km,
        ], $this->mechanic, $at, (string) Str::uuid());

        app(OdometerActions::class)->record(
            ['vehicle_id' => $vehicle->id, 'km' => $km, 'hours' => $hours, 'image' => $this->image()],
            $this->mechanic->id, $at, $order->service_request_id,
        );

        return $order;
    }

    private function checklist(ServiceOrder $order, CheckStageEnum $stage): void
    {
        $template = ChecklistTemplate::with('templateItems')->where(['stage' => $stage, 'active' => true])->first();

        $template && app(FieldControlActions::class)->checklist($order, $this->mechanic, now(), [
            'template_id' => $template->id,
            'answers' => $template->templateItems->map(fn ($item): array => ['item_id' => $item->id, 'result' => ChecklistResultEnum::Ok->value])->all(),
        ]);
    }

    /** @param  array<string, int|float>  $materials */
    private function work(ServiceOrder $order, int $daysAgo, array $materials): void
    {
        $service = app(ServiceActions::class);
        $this->at($daysAgo, 10);
        $this->checklist($order, CheckStageEnum::CheckIn);
        $service->start($order, now());
        $this->at($daysAgo, 70);

        foreach ($materials as $item => $quantity) {
            $service->issueMaterial($order, now(), [
                'item_id' => $this->items[$item]->id, 'quantity' => $quantity,
                'position' => match ($item) {
                    'pads' => PartPositionEnum::FrontAxle->value,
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
            $tasks->start($order, $this->mechanic, now(), ['labor_id' => $labor->id]);
            $tasks->complete($order, $this->mechanic, now(), ['labor_id' => $labor->id]);
        });
        $this->at($daysAgo, 130);
        $service->finish($order, now());

        if (! $close) {
            return;
        }

        $this->checklist($order, CheckStageEnum::CheckOut);
        $control->evidence($order, now(), ['type' => 'AFTER', 'image' => $this->image()]);
        $control->evidence($order, now(), ['type' => 'AFTER', 'image' => $this->image()]);
        $control->signature($order, now(), ['stage' => CheckStageEnum::CheckOut->value, 'signer_name' => 'Carlos Conductor', 'image' => $this->image()]);
        $service->close($order, now(), [], $this->mechanic);
        $service->approve($order, $this->approver, now());
    }

    /** Servicios cerrados, y una orden en curso con compra de emergencia al contado y material devuelto. */
    private function services(): void
    {
        foreach ([[0, 30, ['Mantenimiento preventivo', 'Oil change'], ['oil' => 30, 'filter' => 1], 130], [1, 21, ['Mantenimiento preventivo'], ['oil' => 32, 'filter' => 1], 175], [2, 12, ['Brake service'], ['pads' => 4], 60]] as [$index, $daysAgo, $jobs, $materials, $hours]) {
            $order = $this->open($this->tractors[$index], $daysAgo, $jobs, $hours);
            $this->work($order, $daysAgo, $materials);
            $this->finish($order, $daysAgo, true);
        }

        // En curso: el mecánico compra un filtro con caja chica y devuelve el aceite que sobró antes de cerrar.
        $order = $this->open($this->tractors[4], 1, ['Oil change'], 80);
        $this->work($order, 1, ['oil' => 20, 'filter' => 1]);
        $this->at(1, 90);
        app(PurchaseOrderActions::class)->registerEmergency($order, $this->mechanic, [
            'supplier_id' => $this->suppliers['cash']->id, 'item_id' => $this->items['filter']->id, 'quantity' => 2, 'unit_cost' => 11500,
            'reference' => 'RC-5541', 'images' => [$this->image(), $this->image()],
        ], app(FieldControlActions::class));
        app(ServiceActions::class)->issueMaterial($order, now(), ['item_id' => $this->items['filter']->id, 'quantity' => 1, 'position' => PartPositionEnum::Engine->value]);

        $line = $order->materialIssues()->first()->materialIssueLines()->first();
        app(VoidActions::class)->returnMaterial($order, $this->mechanic, now(), ['line_id' => $line->id, 'quantity' => 5, 'condition' => 'GOOD', 'reason' => 'Sobró aceite del trabajo.']);
    }

    /** Horómetro: una mula con aviso temprano, otra vencida, otra al día y una lectura inusual que solo avisa. */
    private function hours(): void
    {
        $odometer = app(OdometerActions::class);
        $read = fn (Vehicle $vehicle, int $daysAgo, float $hours, array $extra = []) => $odometer->record(
            ['vehicle_id' => $vehicle->id, 'km' => (int) $vehicle->fresh()->current_km + 120, 'hours' => $hours, 'image' => $this->image(), ...$extra],
            $this->mechanic->id, $this->at($daysAgo, 30),
        );

        $read($this->tractors[0], 0, 352);
        $read($this->tractors[1], 0, 430);
        $read($this->tractors[5], 14, 60);
        $read($this->tractors[5], 7, 110);
        $read($this->tractors[5], 0, 150);
        $read($this->tractors[6], 3, 90);
        $read($this->tractors[6], 0, 40);
    }

    private function loans(): void
    {
        $this->at(0);
        $chassis = Vehicle::where('category', AssetCategoryEnum::Chassis)->doesntHave('loans')->orderBy('plate')->limit(4)->get();
        $generator = Vehicle::where('category', AssetCategoryEnum::Generator)->doesntHave('loans')->orderBy('plate')->first();
        $operational = LoanType::where('name', 'Préstamo operativo')->first();
        $rental = LoanType::where('name', 'Alquiler')->first();

        $this->loan($chassis[0], $operational, 40, -10, 'Transportes Aliados SAS', 'Pedro Gómez');
        $this->loan($chassis[1], $operational, 12, 0, 'Carga Express Ltda', 'María Rojas');
        $this->loan($generator, $rental, 5, 25, 'Eventos del Valle SAS', 'Julián Torres', rental: 1200000);
        $returned = $this->loan($chassis[2], $operational, 30, -5, 'Transportes Aliados SAS', 'Pedro Gómez');
        $returned->update(['returned_on' => today()->subDays(3), 'return_condition' => LoanConditionEnum::Fair, 'return_notes' => 'Desgaste en una llanta.']);
        $this->photos($returned, LoanPhotoStageEnum::Return, 3);
    }

    /** @param  int  $dueIn  días desde hoy hasta el retorno pactado (negativo: ya pasó). */
    private function loan(Vehicle $vehicle, LoanType $type, int $daysOut, int $dueIn, string $company, string $person, ?int $rental = null): AssetLoan
    {
        $out = $this->at($daysOut);
        $loan = AssetLoan::create([
            'vehicle_id' => $vehicle->id, 'loan_type_id' => $type->id, 'registered_by_id' => $this->office->id,
            'borrower_name' => $person, 'borrower_phone' => '3001234567', 'receiving_company' => $company,
            'out_on' => $out->toDateString(), 'out_at' => $out, 'expected_return_on' => today()->addDays($dueIn)->toDateString(),
            'location' => 'Patio de '.$company, 'departure_condition' => LoanConditionEnum::Good, 'photos_required' => true, 'rental_amount' => $rental,
        ]);
        $loan->update(['departure_signature_url' => app(FieldControlActions::class)->storeImage("asset-loans/{$loan->id}", $this->image()), 'departure_signature_disk' => config('filesystems.uploads_disk')]);
        $this->photos($loan, LoanPhotoStageEnum::Departure, 3);

        foreach (LoanChecklistItem::where('active', true)->get() as $item) {
            $loan->checklistAnswers()->create(['loan_checklist_item_id' => $item->id, 'condition' => $item->name === 'Luces' ? 'FAIR' : 'GOOD', 'notes' => $item->name === 'Luces' ? 'Una luz trasera opaca.' : null]);
        }

        return $loan;
    }

    private function photos(AssetLoan $loan, LoanPhotoStageEnum $stage, int $count): void
    {
        foreach (range(1, $count) as $number) {
            $path = "asset-loans/{$loan->id}/{$stage->value}-{$number}.png";
            Storage::disk(config('filesystems.uploads_disk'))->put($path, base64_decode(Str::after($this->image(), ',')));
            $loan->photos()->create(['stage' => $stage, 'file_url' => $path, 'disk' => config('filesystems.uploads_disk'), 'original_name' => "{$stage->value}-{$number}.png"]);
        }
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
