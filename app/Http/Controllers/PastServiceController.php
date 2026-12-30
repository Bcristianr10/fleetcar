<?php

namespace App\Http\Controllers;

use App\Actions\RegisterPastService;
use App\Enums\MeterTypeEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\CompanyWorkshop;
use App\Models\JobType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PastServiceController extends Controller
{
    public function create(): View
    {
        return view('service-orders.past', [
            'vehicles' => Vehicle::with('company')->orderBy('plate')->get(),
            'workshops' => Workshop::orderBy('name')->pluck('name', 'id'),
            'mechanics' => User::role(RolesEnum::Mechanic->value)->orderBy('name')->pluck('name', 'id'),
            'jobTypes' => JobType::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request, RegisterPastService $registerPastService): RedirectResponse
    {
        $vehicle = is_scalar($vehicleId = $request->input('vehicle_id')) ? Vehicle::find($vehicleId) : null;
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'workshop_id' => ['required', 'exists:workshops,id', function (string $attribute, mixed $value, \Closure $fail) use ($vehicle): void {
                if ($vehicle && ! CompanyWorkshop::where(['workshop_id' => $value, 'company_id' => $vehicle->company_id])->exists()) {
                    $fail(__('That workshop does not serve the company of the equipment.'));
                }
            }],
            'mechanic_id' => ['required', Rule::in(User::role(RolesEnum::Mechanic->value)->pluck('id'))],
            'type' => ['required', Rule::enum(ServiceRequestTypeEnum::class)->except([ServiceRequestTypeEnum::Attach, ServiceRequestTypeEnum::Detach])],
            'date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'km' => [Rule::requiredIf($vehicle && $vehicle->meter_type !== MeterTypeEnum::None), 'nullable', 'integer', 'min:0', 'max:4000000000'],
            'job_type_ids' => ['required', 'array', 'min:1'],
            'job_type_ids.*' => ['integer', 'distinct', 'exists:job_types,id'],
            'net_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'other_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ], attributes: [
            'vehicle_id' => __('Vehicle'), 'workshop_id' => __('Workshop'), 'mechanic_id' => __('Mechanic'), 'date' => __('Date'),
            'km' => __('Meter reading'), 'job_type_ids' => __('Job types'), 'net_minutes' => __('Minutes worked'), 'other_cost' => __('Materials and other costs'),
        ]);

        $order = $registerPastService->handle($data, $request->user());

        return redirect()->route('service-orders.show', $order)->with('success', __('Saved successfully.'));
    }
}
