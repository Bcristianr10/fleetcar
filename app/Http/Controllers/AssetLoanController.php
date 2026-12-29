<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertStatusEnum;
use App\Actions\FieldControlActions;
use App\Enums\LoanConditionEnum;
use App\Enums\LoanPhotoStageEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\PermissionsEnum;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\AssetLoan;
use App\Models\AssetLoanPhoto;
use App\Models\LoanChecklistItem;
use App\Models\LoanType;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** Préstamos de activos a terceros y su seguimiento. */
class AssetLoanController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');

        return view('asset-loans.index', [
            'status' => $status,
            'loans' => AssetLoan::with(['vehicle', 'loanType'])
                ->when($status === 'open', fn ($query) => $query->whereNull('returned_on'))
                ->when($status === 'overdue', fn ($query) => $query->whereNull('returned_on')->whereDate('expected_return_on', '<', today()))
                ->when($status === 'returned', fn ($query) => $query->whereNotNull('returned_on'))
                ->when($request->query('category'), fn ($query, string $category) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category)))
                ->orderBy('expected_return_on')->get(),
            'out' => AssetLoan::whereNull('returned_on')->when($request->query('category'), fn ($query, string $category) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category)))->get(['expected_return_on']),
            'canManage' => $request->user()->can(PermissionsEnum::ManageAssetLoans->value),
        ]);
    }

    public function show(Request $request, AssetLoan $loan): View
    {
        return view('asset-loans.show', [
            'loan' => $loan->load(['vehicle.company', 'loanType', 'registeredBy', 'photos', 'checklistAnswers.loanChecklistItem', 'notes' => fn ($query) => $query->with('user')->latest('date')]),
            'canManage' => $request->user()->can(PermissionsEnum::ManageAssetLoans->value),
        ]);
    }

    public function create(): View
    {
        return $this->form(new AssetLoan(['out_on' => today()]));
    }

    public function edit(AssetLoan $loan): View
    {
        abort_if($loan->returned_on !== null, 403);

        return $this->form($loan);
    }

    public function store(Request $request, FieldControlActions $control): RedirectResponse
    {
        $data = $this->validated($request, true);

        $loanId = null;

        $loan = rescue(fn () => $this->createLoan($request, $data, $control, $loanId), function (Throwable $exception) use (&$loanId): never {
            // Si algo falla, las fotos y la firma ya subidas no quedan huérfanas en el disco.
            $loanId && Storage::disk(config('filesystems.uploads_disk'))->deleteDirectory("asset-loans/{$loanId}");

            throw $exception;
        }, false);

        return to_route('asset-loans.show', $loan)->with('success', __('Saved successfully.'));
    }

    private function createLoan(Request $request, array $data, FieldControlActions $control, ?int &$loanId): AssetLoan
    {
        return DB::transaction(function () use ($request, $data, $control, &$loanId): AssetLoan {
            $this->lockAvailable($data['vehicle_id']);

            $loan = AssetLoan::create([...Arr::except($data, ['departure_photos', 'departure_signature', 'checklist']), 'registered_by_id' => $request->user()->id, 'photos_required' => true]);
            $loanId = $loan->id;
            $loan->update(['departure_signature_url' => $control->storeImage("asset-loans/{$loan->id}", $data['departure_signature']), 'departure_signature_disk' => config('filesystems.uploads_disk')]);
            $this->storePhotos($loan, LoanPhotoStageEnum::Departure, $data['departure_photos']);

            foreach ($data['checklist'] ?? [] as $itemId => $answer) {
                $loan->checklistAnswers()->create(['loan_checklist_item_id' => $itemId, 'condition' => $answer['condition'], 'notes' => $answer['notes'] ?? null]);
            }

            ActivityLog::record($loan, ActivityActionEnum::Create, null, $loan->attributesToArray());

            return $loan;
        });
    }

    public function update(Request $request, AssetLoan $loan): RedirectResponse
    {
        abort_if($loan->returned_on !== null, 409);
        $data = $this->validated($request);

        DB::transaction(function () use ($loan, $data): void {
            $this->lockAvailable($data['vehicle_id'], $loan);
            $old = $loan->attributesToArray();
            $loan->fill($data);

            // Con otra fecha de retorno los avisos anteriores dejan de aplicar.
            if ($loan->isDirty('expected_return_on')) {
                $this->closeAlerts($loan, AlertStatusEnum::Cancelled);
            }

            $loan->save();
            ActivityLog::record($loan, ActivityActionEnum::Update, $old, $loan->attributesToArray());
        });

        return to_route('asset-loans.show', $loan)->with('success', __('Saved successfully.'));
    }

    public function receive(Request $request, AssetLoan $loan): RedirectResponse
    {
        abort_if($loan->returned_on !== null, 409);
        $data = $request->validate([
            'returned_on' => ['required', 'date', 'after_or_equal:'.$loan->out_on->toDateString(), 'before_or_equal:today'],
            'return_condition' => ['required', Rule::enum(LoanConditionEnum::class)],
            'return_notes' => ['nullable', 'string', 'max:500'],
            'damage_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            // Los préstamos anteriores a las fotos no las exigen.
            'return_photos' => [$loan->photos_required ? 'required' : 'nullable', 'array', ...($loan->photos_required ? ['min:2'] : [])],
            'return_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], ['return_photos.required' => __('Upload at least 2 photos of the equipment.'), 'return_photos.min' => __('Upload at least 2 photos of the equipment.')], attributes: ['return_photos' => __('Photos'), 'returned_on' => __('Return date'), 'return_condition' => __('Condition on return'), 'return_notes' => __('Condition notes'), 'damage_amount' => __('Damage amount')]);
        // Solo un equipo dañado lleva monto.
        $data['damage_amount'] = $data['return_condition'] === LoanConditionEnum::Damaged->value ? $data['damage_amount'] ?? null : null;

        DB::transaction(function () use ($loan, $data): void {
            $loan->update(Arr::except($data, 'return_photos'));
            $this->storePhotos($loan, LoanPhotoStageEnum::Return, $data['return_photos'] ?? []);
            $this->closeAlerts($loan, AlertStatusEnum::Handled);
            ActivityLog::record($loan, ActivityActionEnum::Update, ['returned_on' => null], $data);

            // Un equipo que vuelve dañado no queda disponible hasta repararlo.
            if ($loan->return_condition === LoanConditionEnum::Damaged && $loan->vehicle->operational_status !== OperationalStatusEnum::Inoperative) {
                $vehicle = $loan->vehicle;
                $old = $vehicle->only('operational_status');
                $vehicle->update(['operational_status' => OperationalStatusEnum::Inoperative]);
                ActivityLog::record($vehicle, ActivityActionEnum::Update, $old, $vehicle->only('operational_status'));
            }
        });

        return to_route('asset-loans.show', $loan)->with('success', __('Saved successfully.'));
    }

    /** El monto por daños se puede fijar o corregir después de registrar el regreso. */
    public function damage(Request $request, AssetLoan $loan): RedirectResponse
    {
        abort_unless($loan->returned_on !== null && $loan->return_condition === LoanConditionEnum::Damaged, 409);
        $data = $request->validate(['damage_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999']], attributes: ['damage_amount' => __('Damage amount')]);

        DB::transaction(function () use ($loan, $data): void {
            $old = $loan->only('damage_amount');
            $loan->update($data);
            ActivityLog::record($loan, ActivityActionEnum::Update, $old, $loan->only('damage_amount'));
        });

        return to_route('asset-loans.show', $loan)->with('success', __('Saved successfully.'));
    }

    public function note(Request $request, AssetLoan $loan): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:300'],
        ], attributes: ['note' => __('Follow-up note'), 'location' => __('Current location')]);

        DB::transaction(function () use ($request, $loan, $data): void {
            $loan->notes()->create([...$data, 'user_id' => $request->user()->id, 'date' => now()]);

            if (filled($data['location'] ?? null) && $loan->returned_on === null) {
                $loan->update(['location' => $data['location']]);
            }
        });

        return to_route('asset-loans.show', $loan)->with('success', __('Saved successfully.'));
    }

    /** Un equipo solo puede estar en un préstamo abierto a la vez. */
    private function lockAvailable(int|string $vehicleId, ?AssetLoan $except = null): void
    {
        Vehicle::query()->lockForUpdate()->findOrFail($vehicleId);

        throw_if(AssetLoan::where('vehicle_id', $vehicleId)->whereNull('returned_on')->when($except, fn ($query) => $query->whereKeyNot($except->id))->exists(), ValidationException::withMessages([
            'vehicle_id' => __('That equipment is already on loan.'),
        ]));
    }

    /** @param  list<UploadedFile>  $files */
    private function storePhotos(AssetLoan $loan, LoanPhotoStageEnum $stage, array $files): void
    {
        foreach ($files as $file) {
            $loan->photos()->create([
                'stage' => $stage,
                'file_url' => $file->store("asset-loans/{$loan->id}", config('filesystems.uploads_disk')),
                'disk' => config('filesystems.uploads_disk'),
                'original_name' => str($file->getClientOriginalName())->limit(200, '')->value(),
            ]);
        }
    }

    public function photo(AssetLoanPhoto $photo): StreamedResponse
    {
        return Storage::disk($photo->disk)->response($photo->file_url);
    }

    public function signature(AssetLoan $loan): StreamedResponse
    {
        abort_if($loan->departure_signature_url === null, 404);

        return Storage::disk($loan->departure_signature_disk)->response($loan->departure_signature_url);
    }

    private function form(AssetLoan $loan): View
    {
        return view('asset-loans.form', [
            'checklistItems' => LoanChecklistItem::where('active', true)->orderBy('name')->get(),
            'loan' => $loan,
            'loanTypes' => LoanType::where('active', true)->orWhere('id', $loan->loan_type_id)->orderBy('name')->get(),
            'vehicles' => Vehicle::whereDoesntHave('loans', fn ($query) => $query->whereNull('returned_on')->when($loan->exists, fn ($query) => $query->whereKeyNot($loan->id)))->orderBy('plate')->get(),
        ]);
    }

    private function validated(Request $request, bool $creating = false): array
    {
        $isRental = LoanType::whereKey($request->input('loan_type_id'))->where('is_rental', true)->exists();
        $operational = $request->filled('loan_type_id') && ! $isRental;
        $items = LoanChecklistItem::where('active', true)->pluck('id');

        // La hora se captura en hora local y se guarda en UTC; la fecha de salida sigue a la hora local.
        if ($request->filled('out_at') && is_string($request->input('out_at')) && strtotime((string) $request->input('out_at')) !== false) {
            $local = Carbon::parse($request->input('out_at'), 'America/Bogota');
            $request->merge(['out_at' => $local->copy()->utc()->toDateTimeString(), 'out_on' => $local->toDateString()]);
        }

        $data = $request->validate([
            'rental_amount' => [$isRental ? 'required' : 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'loan_type_id' => ['required', Rule::exists('loan_types', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $request->route('loan')?->loan_type_id))],
            'departure_condition' => ['required', Rule::enum(LoanConditionEnum::class)],
            'departure_notes' => ['nullable', 'string', 'max:500'],
            'borrower_name' => ['required', 'string', 'max:150'],
            'borrower_document' => ['nullable', 'string', 'max:30'],
            'borrower_phone' => [$operational ? 'required' : 'nullable', 'string', 'max:30'],
            'receiving_company' => [$operational ? 'required' : 'nullable', 'string', 'max:150'],
            'out_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(5)->toDateTimeString()],
            'out_on' => ['required', 'date'],
            'expected_return_on' => ['required', 'date', 'after_or_equal:out_on'],
            'location' => ['required', 'string', 'max:300'],
            ...($creating ? [
                'departure_photos' => ['required', 'array', 'min:2'],
                'departure_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
                'departure_signature' => ['required', 'string', 'starts_with:data:image/png;base64,'],
                'checklist' => [$items->isEmpty() ? 'nullable' : 'required', 'array', fn (string $attribute, mixed $value, \Closure $fail) => collect(array_keys((array) $value))->map(fn (mixed $key): int => (int) $key)->sort()->values()->all() === $items->sort()->values()->all() || $fail(__('Answer every item of the checklist.'))],
                'checklist.*.condition' => ['required', Rule::enum(LoanConditionEnum::class)],
                'checklist.*.notes' => ['nullable', 'string', 'max:300'],
            ] : []),
        ], [
            'departure_photos.min' => __('Upload at least 2 photos of the equipment.'),
            'departure_photos.required' => __('Upload at least 2 photos of the equipment.'),
            'departure_signature.required' => __('The recipient must sign.'),
        ], attributes: [
            'rental_amount' => __('Rental amount'), 'vehicle_id' => __('Vehicle'), 'loan_type_id' => __('Loan type'), 'departure_condition' => __('Condition at departure'), 'departure_notes' => __('Condition notes'), 'borrower_name' => __('Borrower'), 'borrower_document' => __('Document'), 'borrower_phone' => __('Phone'),
            'out_at' => __('Departure date and time'), 'receiving_company' => __('Receiving company'), 'departure_photos' => __('Photos'), 'out_on' => __('Departure date'), 'expected_return_on' => __('Expected return'), 'location' => __('Current location'),
        ]);

        // Fuera de un alquiler no hay monto.
        return $isRental ? $data : [...$data, 'rental_amount' => null];
    }

    private function closeAlerts(AssetLoan $loan, AlertStatusEnum $status): void
    {
        Alert::where(['entity' => $loan->getTable(), 'entity_id' => $loan->id])
            ->whereIn('status', [AlertStatusEnum::Scheduled, AlertStatusEnum::Triggered])
            ->update(['status' => $status, 'handled_at' => now(), 'handled_by' => auth()->id()]);
    }
}
