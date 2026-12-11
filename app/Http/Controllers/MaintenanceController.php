<?php

namespace App\Http\Controllers;

use App\Actions\MaintenanceSchedule;
use App\Enums\ActivityActionEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\PermissionsEnum;
use App\Models\ActivityLog;
use App\Models\JobType;
use App\Models\MaintenancePlan;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $plans = $this->plans($request)->where('active', true)->get();

        return view('maintenance.index', [
            'month' => $month,
            'entries' => $this->schedule->month($plans, $month),
            // Sin fecha: dependen del uso y el equipo aún no tiene promedio diario.
            'undated' => $plans->whereNull('next_due_on'),
        ]);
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
        DB::transaction(function () use ($plan): void {
            $this->schedule->closeAlerts($plan, AlertStatusEnum::Cancelled);
            $plan->delete();
            ActivityLog::record($plan, ActivityActionEnum::Other, $plan->attributesToArray());
        });

        return to_route('maintenance.plans')->with('success', __('Deleted successfully.'));
    }

    private function plans(Request $request)
    {
        return MaintenancePlan::with(['vehicle', 'jobType'])
            ->when($request->query('category'), fn ($query, string $category) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category)));
    }

    private function form(MaintenancePlan $plan): View
    {
        return view('maintenance.form', [
            'plan' => $plan,
            'vehicles' => Vehicle::orderBy('plate')->get()->mapWithKeys(fn (Vehicle $vehicle): array => [$vehicle->id => collect([$vehicle->plate, $vehicle->category?->label()])->filter()->implode(' · ')]),
            'jobTypes' => JobType::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    private function save(Request $request, MaintenancePlan $plan): RedirectResponse
    {
        $positive = ['nullable', 'integer', 'min:1', 'max:4000000000'];
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'job_type_id' => ['required', 'exists:job_types,id', Rule::unique('maintenance_plans')->where('vehicle_id', $request->input('vehicle_id'))->ignore($plan->id)],
            'interval_days' => ['required_without:interval_meter', ...$positive],
            'interval_meter' => $positive,
            'last_done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'last_done_meter' => ['nullable', 'integer', 'min:0', 'max:4000000000'],
        ], ['job_type_id.unique' => __('That equipment already has a plan for this job.')], [
            'vehicle_id' => __('Vehicle'), 'job_type_id' => __('Job'), 'interval_days' => __('Every (days)'),
            'interval_meter' => __('Every (km or hours)'), 'last_done_on' => __('Last done on'), 'last_done_meter' => __('Last done at (km or hours)'),
        ]);

        DB::transaction(function () use ($request, $plan, $data): void {
            $isNew = ! $plan->exists;
            $old = $isNew ? null : $plan->attributesToArray();
            // Sin último registro, el ciclo empieza hoy y desde la lectura actual.
            $data['last_done_on'] ??= today()->toDateString();
            $data['last_done_meter'] ??= Vehicle::find($data['vehicle_id'])->current_km;
            $plan->fill([...$data, 'active' => $request->boolean('active')])->save();
            $this->schedule->closeAlerts($plan, AlertStatusEnum::Cancelled);
            $this->schedule->refresh($plan);

            ActivityLog::record($plan, $isNew ? ActivityActionEnum::Create : ActivityActionEnum::Update, $old, $plan->attributesToArray());
        });

        return to_route('maintenance.plans')->with('success', __('Saved successfully.'));
    }
}
