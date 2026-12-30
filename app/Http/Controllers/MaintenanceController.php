<?php

namespace App\Http\Controllers;

use App\Actions\MaintenanceSchedule;
use App\Enums\ActivityActionEnum;
use App\Enums\AssetCategoryEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\PermissionsEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\ActivityLog;
use App\Models\JobType;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrder;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Calendario mensual de mantenimiento preventivo y sus planes. */
class MaintenanceController extends Controller
{
    public function __construct(private MaintenanceSchedule $schedule) {}

    public function index(Request $request): View
    {
        $month = $request->date('month', 'Y-m')?->toImmutable()->startOfMonth() ?? CarbonImmutable::today()->startOfMonth();
        $plans = $this->plans($request)->whereNotNull('vehicle_id')->where('active', true)->get();

        return view('maintenance.index', [
            'month' => $month,
            'entries' => $this->schedule->month($plans, $month),
            'statuses' => $plans->mapWithKeys(fn (MaintenancePlan $plan): array => [$plan->id => $this->schedule->status($plan)]),
            // Sin fecha: dependen del uso y el equipo aún no tiene promedio diario.
            'undated' => $plans->whereNull('next_due_on'),
            'completed' => $this->completed($request, $month),
        ]);
    }

    /** Órdenes cerradas en el mes que son preventivas, cumplen un plan o hacen un trabajo de plan. */
    private function completed(Request $request, CarbonImmutable $month): Collection
    {
        return ServiceOrder::with(['serviceRequest.vehicle', 'labors.jobType', 'workshop'])
            ->where('status', ServiceOrderStatusEnum::Closed)
            ->whereBetween('finished_at', [$month, $month->endOfMonth()])
            ->whereHas('serviceRequest', fn ($query) => $query->visibleTo($request->user())
                ->when($request->query('category'), fn ($query, string $category) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category))))
            ->where(fn ($query) => $query
                ->whereHas('serviceRequest', fn ($query) => $query->where('type', ServiceRequestTypeEnum::Preventive)->orWhereNotNull('maintenance_plan_id'))
                ->orWhereHas('labors', fn ($query) => $query->whereIn('job_type_id', MaintenancePlan::select('job_type_id'))))
            ->orderByDesc('finished_at')->get();
    }

    /** Resumen de una orden cerrada, pensado para abrirse en un modal sin salir del listado. */
    public function order(Request $request, ServiceOrder $order): View
    {
        abort_unless($order->serviceRequest->isVisibleTo($request->user()), 403);

        return view('maintenance.order', ['order' => $order->load(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'workshop', 'labors.jobType', 'historicalPartUsages.item', 'materialIssues.materialIssueLines.batch.purchaseOrderLine.item'])]);
    }

    public function list(Request $request): View
    {
        return view('maintenance.plans', [
            'plans' => $this->plans($request)->orderBy('next_due_on')->get(),
            'canManage' => $request->user()->can(PermissionsEnum::ManageMaintenancePlans->value),
        ]);
    }

    public function create(): View
    {
        return $this->form(new MaintenancePlan(['active' => true]));
    }

    public function edit(MaintenancePlan $plan): View
    {
        return $this->form($plan);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new MaintenancePlan);
    }

    public function update(Request $request, MaintenancePlan $plan): RedirectResponse
    {
        return $this->save($request, $plan);
    }

    public function destroy(MaintenancePlan $plan): RedirectResponse
    {
        // Lo heredado no se borra: se excluye editándolo.
        abort_if($plan->template_id !== null, 403);

        DB::transaction(function () use ($plan): void {
            $vehicle = $plan->vehicle;
            $plan->instances->each(fn (MaintenancePlan $instance) => $this->schedule->remove($instance));
            $this->schedule->remove($plan);
            ActivityLog::record($plan, ActivityActionEnum::Other, $plan->attributesToArray());
            // Si había un plan de categoría para ese trabajo, el equipo vuelve a heredarlo.
            $vehicle && $this->schedule->syncVehicle($vehicle);
        });

        return to_route('maintenance.plans')->with('success', __('Deleted successfully.'));
    }

    private function plans(Request $request)
    {
        return MaintenancePlan::with(['vehicle', 'jobType', 'template'])
            ->when($request->query('category'), fn ($query, string $category) => $query->where(fn ($query) => $query
                ->whereHas('vehicle', fn ($query) => $query->ofCategory($category))->orWhere('category', $category)));
    }

    private function form(MaintenancePlan $plan): View
    {
        return view('maintenance.form', [
            'plan' => $plan,
            'categories' => AssetCategoryEnum::options(),
            'vehicles' => Vehicle::orderBy('plate')->get()->mapWithKeys(fn (Vehicle $vehicle): array => [$vehicle->id => collect([$vehicle->plate, $vehicle->category?->label()])->filter()->implode(' · ')]),
            'jobTypes' => JobType::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    private function save(Request $request, MaintenancePlan $plan): RedirectResponse
    {
        if ($plan->template_id !== null) {
            return $this->saveInherited($request, $plan);
        }

        // "vehicle:ID" o "category:CODIGO"; al editar no se puede cambiar.
        $target = $plan->exists ? ($plan->vehicle_id ? "vehicle:{$plan->vehicle_id}" : "category:{$plan->category->value}") : (string) $request->input('target');
        [$kind, $key] = array_pad(explode(':', $target, 2), 2, null);
        $isCategory = $kind === 'category';
        $positive = ['nullable', 'integer', 'min:1', 'max:4000000000'];
        $warning = ['nullable', 'integer', 'min:0', 'max:4000000000'];
        $data = $request->merge(['target' => $target, 'job_type_id' => $plan->exists ? $plan->job_type_id : $request->input('job_type_id')])->validate([
            'target' => ['required', fn (string $attribute, mixed $value, Closure $fail) => match (true) {
                $kind === 'vehicle' && Vehicle::whereKey($key)->exists(), $isCategory && AssetCategoryEnum::tryFrom((string) $key) !== null => null,
                default => $fail(__('Choose the equipment or the category.')),
            }],
            'job_type_id' => ['required', 'exists:job_types,id', Rule::unique('maintenance_plans')->where(fn ($query) => $isCategory
                ? $query->where('category', $key)
                : $query->where('vehicle_id', $key)->whereNull('template_id'))->ignore($plan->id)],
            'interval_days' => [MaintenanceSchedule::usesMeter() ? 'required_without_all:interval_meter,interval_hours' : 'required', ...$positive],
            'interval_meter' => $positive,
            'interval_hours' => $positive,
            'warn_hours' => $warning,
            'warn_km' => $warning,
            'warn_days' => $warning,
            'last_done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'last_done_meter' => ['nullable', 'integer', 'min:0', 'max:4000000000'],
            'last_done_hours' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], ['job_type_id.unique' => __('That equipment or category already has a plan for this job.')], [
            'target' => __('Applies to'), 'job_type_id' => __('Job'), 'interval_days' => __('Every (days)'),
            'interval_meter' => __('Every (km or hours)'), 'interval_hours' => __('Every (engine hours)'), 'warn_hours' => __('Warn hours before'), 'warn_km' => __('Warn km before'), 'warn_days' => __('Warn days before'), 'last_done_hours' => __('Last done at (engine hours)'), 'last_done_on' => __('Last done on'), 'last_done_meter' => __('Last done at (km or hours)'),
        ]);

        DB::transaction(function () use ($request, $plan, $data, $isCategory, $key): void {
            $isNew = ! $plan->exists;
            $old = $isNew ? null : $plan->attributesToArray();

            if ($isCategory) {
                $plan->fill([...Arr::only($data, ['job_type_id', 'interval_days', 'interval_meter', 'interval_hours', 'warn_hours', 'warn_km', 'warn_days']), 'category' => $key, 'vehicle_id' => null, 'active' => $request->boolean('active')])->save();
                $this->schedule->syncTemplate($plan);
            } else {
                $vehicle = Vehicle::findOrFail($key);
                // Un plan propio reemplaza al heredado para el mismo trabajo y conserva su historial.
                $inherited = $vehicle->maintenancePlans()->where('job_type_id', $data['job_type_id'])->whereNotNull('template_id')->first();
                $data['last_done_on'] ??= $inherited?->last_done_on?->toDateString() ?? today()->toDateString();
                $data['last_done_meter'] ??= $inherited?->last_done_meter ?? $vehicle->current_km;
                $data['last_done_hours'] ??= $inherited?->last_done_hours ?? $vehicle->current_hours;
                $inherited && $this->schedule->remove($inherited);

                $plan->fill([...Arr::only($data, ['job_type_id', 'interval_days', 'interval_meter', 'interval_hours', 'warn_hours', 'warn_km', 'warn_days', 'last_done_on', 'last_done_meter', 'last_done_hours']), 'vehicle_id' => $vehicle->id, 'active' => $request->boolean('active')])->save();
                $this->schedule->closeAlerts($plan, AlertStatusEnum::Cancelled);
                $this->schedule->refresh($plan);
            }

            ActivityLog::record($plan, $isNew ? ActivityActionEnum::Create : ActivityActionEnum::Update, $old, $plan->attributesToArray());
        });

        return to_route('maintenance.plans')->with('success', __('Saved successfully.'));
    }

    /** Un plan heredado sigue el intervalo de su categoría: solo se ajusta el último registro o se excluye. */
    private function saveInherited(Request $request, MaintenancePlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'last_done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'last_done_meter' => ['nullable', 'integer', 'min:0', 'max:4000000000'],
            'last_done_hours' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        DB::transaction(function () use ($request, $plan, $data): void {
            $old = $plan->attributesToArray();
            $plan->fill([
                'last_done_on' => $data['last_done_on'] ?? $plan->last_done_on,
                'last_done_meter' => $data['last_done_meter'] ?? $plan->last_done_meter,
                'last_done_hours' => $data['last_done_hours'] ?? $plan->last_done_hours,
                'is_excluded' => ! $request->boolean('active'),
                'active' => $request->boolean('active') && $plan->template->active,
            ])->save();
            $this->schedule->closeAlerts($plan, AlertStatusEnum::Cancelled);
            $this->schedule->refresh($plan);
            ActivityLog::record($plan, ActivityActionEnum::Update, $old, $plan->attributesToArray());
        });

        return to_route('maintenance.plans')->with('success', __('Saved successfully.'));
    }
}
