<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\AssetCategoryEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\OwnershipEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ItemTypeEnum;
use App\Helpers\Ean13;
use App\Enums\PermissionsEnum;
use App\Enums\PortalSectionEnum;
use App\Enums\RolesEnum;
use App\Models\ActivityLog;
use App\Models\AssetLoan;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Company;
use App\Models\EngineType;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\SystemSetting;
use App\Models\LoanChecklistItem;
use App\Models\LoanType;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\ServicePackage;
use App\Models\Supplier;
use App\Models\User;
use App\Actions\AssetLinkActions;
use App\Models\Vehicle;
use App\Models\Workshop;
use App\Models\ServiceRequest;
use App\Enums\ServiceOrderStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** CRUD común de los catálogos. Solo se elimina lo que no se ha usado. */
class CatalogController extends Controller
{
    public function __construct(private AssetLinkActions $links) {}

    public function index(Request $request): View
    {
        [$model, $section] = $this->catalog($request);

        return view('catalogs.index', [
            'section' => $section,
            'records' => $section === PortalSectionEnum::Vehicles
                ? Vehicle::with(['engineType', 'mountedOn', 'mountedUnit'])->ofCategory($request->query('category'))->orderBy('plate')->get()
                : $model::query()->when($section === PortalSectionEnum::JobTypes, fn ($query) => $query->with('jobCategory'))->orderBy('name')->get(),
            // Vehículos con una orden sin cerrar.
            'openOrders' => $section === PortalSectionEnum::Vehicles
                ? ServiceRequest::whereHas('serviceOrder', fn ($query) => $query->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided]))->pluck('vehicle_id')->flip()
                : collect(),
            'onLoan' => $section === PortalSectionEnum::Vehicles ? AssetLoan::whereNull('returned_on')->pluck('vehicle_id')->flip() : collect(),
            'canManage' => $request->user()->can(($section === PortalSectionEnum::Vehicles ? PermissionsEnum::ManageVehicles : $section->permission())->value),
        ]);
    }

    public function create(Request $request): View
    {
        [$model, $section] = $this->catalog($request);

        return $this->form(new $model, $section);
    }

    public function edit(Request $request, int $id): View
    {
        [$model, $section] = $this->catalog($request);

        return $this->form($model::findOrFail($id), $section);
    }

    public function store(Request $request): RedirectResponse
    {
        [$model, $section] = $this->catalog($request);

        return $this->save($request, new $model, $section);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        [$model, $section] = $this->catalog($request);

        return $this->save($request, $model::findOrFail($id), $section);
    }

    /** El orden de las filas es el orden de revisión. */
    private function syncPoints(ChecklistTemplate $template, array $points): void
    {
        // Libera los números de orden antes de reasignarlos (son únicos por plantilla).
        $template->templateItems()->increment('sort_order', 1000);
        $kept = [];

        foreach (array_values($points) as $index => $point) {
            $item = $template->templateItems()->findOrNew($point['id'] ?? null);
            $item->fill(['description' => $point['description'], 'required' => ! empty($point['required']), 'sort_order' => $index + 1])->save();
            $kept[] = $item->id;
        }

        $template->templateItems()->whereNotIn('id', $kept)->get()->each(function (ChecklistTemplateItem $item): void {
            throw_if($item->answers()->exists(), ValidationException::withMessages([
                'points' => __('":name" already has answers and cannot be removed.', ['name' => $item->description]),
            ]));

            $item->delete();
        });
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        [$model, $section] = $this->catalog($request);
        $record = $model::findOrFail($id);

        try {
            DB::transaction(function () use ($record, $section): void {
                match ($section) {
                    PortalSectionEnum::Suppliers => $record->items()->detach(),
                    PortalSectionEnum::Items => $record->suppliers()->detach(),
                    PortalSectionEnum::Companies => $record->workshops()->detach(),
                    PortalSectionEnum::Workshops => [$record->companies()->detach(), $record->users()->detach()],
                    PortalSectionEnum::Checklists => $record->templateItems()->delete(),
                    PortalSectionEnum::ServicePackages => $record->jobTypes()->detach(),
                    PortalSectionEnum::JobTypes => $record->items()->detach(),
                    default => null,
                };

                $record->delete();
                ActivityLog::record($record, ActivityActionEnum::Other, $record->attributesToArray());
            });
        } catch (QueryException $exception) {
            throw_unless($exception->getCode() === '23000', $exception);

            return back()->withErrors(['record' => __('":name" is already in use and cannot be deleted. Deactivate it instead.', ['name' => $record->name ?? $record->plate])]);
        }

        return to_route("{$section->value}.index")->with('success', __('Deleted successfully.'));
    }

    private function form(Model $record, PortalSectionEnum $section): View
    {
        return view('catalogs.form', ['record' => $record, 'section' => $section, 'fields' => $this->fields($section, $record)]);
    }

    private function save(Request $request, Model $record, PortalSectionEnum $section): RedirectResponse
    {
        if ($section === PortalSectionEnum::Vehicles) {
            $meter = $request->input('meter_type') ?: (AssetCategoryEnum::tryFrom((string) $request->input('category'))?->defaultMeter() ?? MeterTypeEnum::Km)->value;
            $request->merge([
                'plate' => str($request->input('plate'))->upper()->replace(' ', '')->value(),
                'meter_type' => $meter,
                // Sin medidor no hay lectura inicial que pedir.
                ...($meter === MeterTypeEnum::None->value && ! $record->exists ? ['current_km' => 0] : []),
            ]);
        }

        $fields = collect($this->fields($section, $record));
        $data = $request->validate($fields->map(fn (array $field): array => $field['rules'])->all() + $fields
            ->where('type', 'multiple')->mapWithKeys(fn (array $field, string $name): array => ["{$name}.*" => ['integer', Rule::in($field['options']->keys())]])->all()
            + ($section === PortalSectionEnum::Checklists ? [
                'points.*.id' => ['nullable', 'integer'],
                'points.*.description' => ['required', 'string', 'max:200'],
                'points.*.required' => ['nullable', 'boolean'],
            ] : []),
            attributes: $fields->map(fn (array $field): string => $field['label'])->all());

        DB::transaction(function () use ($request, $record, $fields, $data): void {
            $isNew = ! $record->exists;
            $old = $isNew ? null : $record->attributesToArray();

            $record->fill($fields->except(['mounted_on_id', 'mounted_unit_id'])->whereNotIn('type', ['multiple', 'rows'])->map(fn (array $field, string $name) => $field['type'] === 'checkbox' ? $request->boolean($name) : ($data[$name] ?? null))->all())->save();

            $fields->where('type', 'multiple')->each(fn (array $field, string $name) => $record->{$name}()->sync($data[$name] ?? []));

            if ($record instanceof Vehicle) {
                $field = $record->category === AssetCategoryEnum::Chassis ? 'mounted_unit_id' : 'mounted_on_id';
                $this->links->assign($record->load('mountedOn', 'mountedUnit'), (int) ($data[$field] ?? 0) ?: null, $field);
            }

            if ($record instanceof ChecklistTemplate) {
                $this->syncPoints($record, $data['points']);
            }

            ActivityLog::record($record, $isNew ? ActivityActionEnum::Create : ActivityActionEnum::Update, $old, $record->attributesToArray());
        });

        return to_route("{$section->value}.index")->with('success', __('Saved successfully.'));
    }

    /** @return array{class-string<Model>, PortalSectionEnum} */
    private function catalog(Request $request): array
    {
        $section = PortalSectionEnum::from(str($request->route()->getName())->before('.')->value());

        return [match ($section) {
            PortalSectionEnum::Suppliers => Supplier::class,
            PortalSectionEnum::Items => Item::class,
            PortalSectionEnum::ItemCategories => ItemCategory::class,
            PortalSectionEnum::Companies => Company::class,
            PortalSectionEnum::Workshops => Workshop::class,
            PortalSectionEnum::Vehicles => Vehicle::class,
            PortalSectionEnum::JobCategories => JobCategory::class,
            PortalSectionEnum::ServicePackages => ServicePackage::class,
            PortalSectionEnum::JobTypes => JobType::class,
            PortalSectionEnum::EngineTypes => EngineType::class,
            PortalSectionEnum::LoanTypes => LoanType::class,
            PortalSectionEnum::LoanChecklistItems => LoanChecklistItem::class,
            PortalSectionEnum::Checklists => ChecklistTemplate::class,
        }, $section];
    }

    private function fields(PortalSectionEnum $section, Model $record): array
    {
        $field = fn (string $label, string $type, array $rules, mixed $options = null, ?string $hint = null): array => compact('label', 'type', 'rules', 'options', 'hint');
        $name = $field(__('Name'), 'text', ['required', 'string', 'max:150']);
        $active = $field(__('Active'), 'checkbox', ['boolean']);
        $integer = fn (string $label, bool $required = false): array => $field($label, 'integer', [$required ? 'required' : 'nullable', 'integer', 'min:0', 'max:4000000000']);
        $multiple = fn (string $label, string $model): array => $field($label, 'multiple', ['nullable', 'array'], $model::orderBy('name')->pluck('name', 'id'));

        $globalMargin = (float) SystemSetting::find('parts_margin_percent')?->value;
        $margin = fn (string $hint): array => $field(__('Profit percentage'), 'decimal', ['nullable', 'numeric', 'min:0', 'max:1000'], null, $hint);

        return match ($section) {
            PortalSectionEnum::ItemCategories => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:60', Rule::unique('item_categories', 'name')->ignore($record->getKey())]),
                'margin_percent' => $margin(__('Leave empty to use the global value (:value%).', ['value' => $globalMargin])),
                'active' => $active,
            ],
            PortalSectionEnum::Suppliers => [
                'name' => $name,
                'active' => $active,
                'payment_terms' => $field(__('Payment terms'), 'select', ['required', Rule::enum(PaymentTermsEnum::class)], PaymentTermsEnum::options()),
                'items' => $multiple(__('Items'), Item::class),
            ],
            PortalSectionEnum::Companies => ['name' => $name, 'active' => $active, 'workshops' => $multiple(__('Workshops'), Workshop::class)],
            PortalSectionEnum::Items => [
                'code' => $field(__('EAN-13 code'), 'text', ['nullable', 'digits_between:12,13', fn (string $attribute, mixed $value, \Closure $fail) => match (true) {
                    ! Ean13::isValid(Ean13::normalize($value)) => $fail(__('The EAN-13 check digit is not valid.')),
                    Item::where('code', Ean13::normalize($value))->whereKeyNot($record->getKey())->exists() => $fail(__('That code is already used by another item.')),
                    default => null,
                }]),
                'name' => $name,
                'type' => $field(__('Type'), 'select', ['required', Rule::enum(ItemTypeEnum::class)], collect(ItemTypeEnum::cases())->mapWithKeys(fn (ItemTypeEnum $type): array => [$type->value => $type->label()])),
                'unit' => $field(__('Inventory unit'), 'text', ['required', 'string', 'max:20'], null, __('The unit in which it is stored and consumed, e.g. Unit.')),
                'purchase_unit' => $field(__('Purchase unit'), 'text', ['nullable', 'string', 'max:20'], null, __('How it is bought, e.g. Box. Leave empty if it is bought by inventory unit.')),
                'conversion_factor' => $field(__('Units per purchase unit'), 'decimal', ['required', 'numeric', 'gt:0', 'max:999999'], null, __('E.g. 100 if a box has 100 units.')),
                'lifespan_km' => $integer(__('Lifespan (km)')),
                'lifespan_days' => $integer(__('Lifespan (days)')),
                'warning_km' => $integer(__('Warning (km)')),
                'warning_days' => $integer(__('Warning (days)')),
                'is_high_rotation' => $field(__('High rotation part'), 'checkbox', ['boolean']),
                'item_category_id' => $field(__('Category'), 'select', ['nullable', 'exists:item_categories,id'], ['' => '—'] + ItemCategory::where('active', true)->orWhere('id', $record->item_category_id)->orderBy('name')->pluck('name', 'id')->all()),
                'margin_percent' => $margin(__('Leave empty to use the category value, or the global one (:value%).', ['value' => $globalMargin])),
            ],
            PortalSectionEnum::Workshops => [
                'name' => $name,
                'active' => $active,
                'latitude' => $field(__('Latitude'), 'decimal', ['nullable', 'numeric', 'between:-90,90']),
                'longitude' => $field(__('Longitude'), 'decimal', ['nullable', 'numeric', 'between:-180,180']),
                'radius_meters' => $integer(__('Radius (meters)'), true),
                'tolerance_meters' => $integer(__('Tolerance (meters)'), true),
                'companies' => $multiple(__('Companies'), Company::class),
                'users' => $field(__('Mechanics'), 'multiple', ['nullable', 'array'], User::role(RolesEnum::Mechanic->value)->orderBy('name')->pluck('name', 'id')),
                'requires_location' => $field(__('Requires location'), 'checkbox', ['boolean']),
            ],
            PortalSectionEnum::Vehicles => [
                'plate' => $field(__('Plate or code'), 'text', ['required', 'string', 'max:15', Rule::unique('vehicles', 'plate')->ignore($record->getKey())]),
                'category' => $field(__('Category'), 'select', ['required', Rule::enum(AssetCategoryEnum::class)], ['' => '—'] + AssetCategoryEnum::options()),
                'meter_type' => $field(__('Meter'), 'select', ['required', Rule::enum(MeterTypeEnum::class)], ['' => __('According to the category')] + MeterTypeEnum::options()),
                'engine_type_id' => [...$field(__('Engine type'), 'select', ['nullable', 'exists:engine_types,id'], ['' => '—'] + EngineType::where('active', true)->orWhere('id', $record->engine_type_id)->orderBy('name')->pluck('name', 'id')->all()), 'showIf' => ['category', AssetCategoryEnum::Tractor->value]],
                'mounted_on_id' => [...$field(__('Mounted on chassis'), 'select', ['nullable', 'exists:vehicles,id'], ['' => '—'] + Vehicle::where('category', AssetCategoryEnum::Chassis)->where(fn ($query) => $query->whereDoesntHave('mountedUnit')->orWhere('id', $record->mounted_on_id))->orderBy('plate')->pluck('plate', 'id')->all(), __('Leave empty to separate it. Orders can also associate or separate them.')), 'showIf' => ['category', AssetCategoryEnum::Generator->value]],
                'mounted_unit_id' => [...$field(__('Carries generator'), 'select', ['nullable', 'exists:vehicles,id'], ['' => '—'] + Vehicle::where('category', AssetCategoryEnum::Generator)->where(fn ($query) => $query->whereNull('mounted_on_id')->orWhere('mounted_on_id', $record->getKey()))->orderBy('plate')->pluck('plate', 'id')->all(), __('Leave empty to separate it. Orders can also associate or separate them.')), 'showIf' => ['category', AssetCategoryEnum::Chassis->value]],
                'unit_code' => $field(__('Door code'), 'text', ['nullable', 'string', 'max:20'], null, __('Code painted on the side doors. It can be used to search for the vehicle.')),
                'model' => $field(__('Model'), 'text', ['nullable', 'string', 'max:60']),
                'vin' => $field(__('VIN'), 'text', ['nullable', 'string', 'max:20']),
                'engine_number' => $field(__('Engine number'), 'text', ['nullable', 'string', 'max:40']),
                'color' => $field(__('Illustration color'), 'color', ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/']),
                'ownership' => $field(__('Ownership'), 'select', ['required', Rule::enum(OwnershipEnum::class)], OwnershipEnum::options(), __('External equipment: its maintenance is billed to the owner and shows in the finance report.')),
                'operational_status' => $field(__('Operational status'), 'select', ['required', Rule::enum(OperationalStatusEnum::class)], OperationalStatusEnum::options()),
                'description' => $field(__('Description'), 'text', ['nullable', 'string', 'max:150']),
                'company_id' => $field(__('Company'), 'select', ['required', 'exists:companies,id'], Company::orderBy('name')->pluck('name', 'id')),
                // Después del alta solo cambia con lecturas de odómetro.
                ...($record->exists ? [] : ['current_km' => $integer(__('Current meter reading'), true), 'current_hours' => $field(__('Engine hours'), 'decimal', ['nullable', 'numeric', 'min:0', 'max:99999999'])]),
                'warranty_until_date' => $field(__('Warranty until (date)'), 'date', ['nullable', 'date']),
                'warranty_until_km' => $integer(__('Warranty until (km or hours)')),
            ],
            PortalSectionEnum::LoanChecklistItems => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:80', Rule::unique('loan_checklist_items', 'name')->ignore($record->getKey())]),
                'active' => $active,
            ],
            PortalSectionEnum::LoanTypes => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:60', Rule::unique('loan_types', 'name')->ignore($record->getKey())]),
                'is_rental' => $field(__('Rental (charges an amount)'), 'checkbox', ['boolean']),
                'active' => $active,
            ],
            PortalSectionEnum::EngineTypes => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:60', Rule::unique('engine_types', 'name')->ignore($record->getKey())]),
                'active' => $active,
            ],
            PortalSectionEnum::JobCategories => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:60', Rule::unique('job_categories', 'name')->ignore($record->getKey())]),
                'active' => $active,
            ],
            PortalSectionEnum::ServicePackages => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:150', Rule::unique('service_packages', 'name')->ignore($record->getKey())]),
                'active' => $active,
                'jobTypes' => $multiple(__('Jobs'), JobType::class),
            ],
            PortalSectionEnum::JobTypes => [
                'job_category_id' => $field(__('Category'), 'select', ['required', 'exists:job_categories,id'], JobCategory::where('active', true)->orWhere('id', $record->job_category_id)->orderBy('name')->pluck('name', 'id')->all()),
                'name' => $name,
                'flat_rate' => $field(__('Flat rate'), 'money', ['required', 'decimal:0,2', 'min:0', 'max:999999999999']),
                'estimated_duration_minutes' => $integer(__('Estimated duration (minutes)')),
                'items' => $multiple(__('Suggested parts'), Item::class),
            ],
            PortalSectionEnum::Checklists => [
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:120']),
                'stage' => $field(__('Stage'), 'select', ['required', Rule::enum(CheckStageEnum::class)], collect(CheckStageEnum::cases())->mapWithKeys(fn (CheckStageEnum $stage): array => [$stage->value => $stage->label()])),
                'active' => $active,
                'points' => $field(__('Checklist points'), 'rows', ['required', 'array', 'min:1', 'max:200']),
            ],
        };
    }
}
