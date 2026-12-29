<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\AssetCategoryEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\OwnershipEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\PortalSectionEnum;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\EngineType;
use App\Models\Item;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Carga masiva desde CSV (Excel: "Guardar como CSV"). Se importa todo o nada; lo existente se omite. */
class ImportController extends Controller
{
    private const array COLUMNS = [
        'vehicles' => ['plate', 'company', 'current_km', 'warranty_until_date', 'warranty_until_km', 'category', 'description', 'engine_type', 'vin', 'engine_number', 'model', 'operational_status', 'ownership', 'unit_code'],
        'items' => ['name', 'type', 'unit', 'lifespan_km', 'lifespan_days', 'warning_km', 'warning_days'],
    ];

    public function create(Request $request): View
    {
        $section = $this->section($request);

        return view('catalogs.import', ['section' => $section, 'columns' => self::COLUMNS[$section->value]]);
    }

    public function template(Request $request): StreamedResponse
    {
        $section = $this->section($request);

        // El BOM hace que Excel lea bien los acentos.
        return response()->streamDownload(fn () => print "\xEF\xBB\xBF".implode(';', self::COLUMNS[$section->value])."\r\n", "{$section->value}.csv", ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request): RedirectResponse
    {
        $section = $this->section($request);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv,txt', 'max:2048']], attributes: ['file' => __('File')])['file'];
        $rows = $this->read($file->getRealPath(), self::COLUMNS[$section->value]);

        $created = DB::transaction(function () use ($rows, $section): int {
            $created = 0;
            $errors = [];

            foreach ($rows as $number => $row) {
                try {
                    $record = $section === PortalSectionEnum::Vehicles ? $this->vehicle($row) : $this->item($row);

                    if ($record) {
                        ActivityLog::record($record, ActivityActionEnum::Create, null, $record->attributesToArray());
                        $created++;
                    }
                } catch (ValidationException $exception) {
                    $errors[] = __('Line :number: :error', ['number' => $number, 'error' => $exception->validator->errors()->first()]);
                }
            }

            throw_if($errors !== [], ValidationException::withMessages(['file' => array_slice($errors, 0, 10)]));

            return $created;
        });

        return to_route("{$section->value}.index")->with('success', __(':count records imported, :skipped already existed.', ['count' => $created, 'skipped' => $rows->count() - $created]));
    }

    /**
     * @param  list<string>  $columns
     * @return Collection<int, array<string, ?string>> indexada por número de línea
     */
    private function read(string $path, array $columns): Collection
    {
        $content = (string) file_get_contents($path);
        // Excel en Windows suele guardar en Windows-1252.
        $content = mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        $lines = preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $content));
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn (?string $name): string => strtolower(trim((string) $name)), str_getcsv($lines[0], $delimiter, '"', ''));

        throw_if(array_diff(array_slice($columns, 0, 3), $header) !== [], ValidationException::withMessages(['file' => __('The first line must have the columns of the template.')]));

        $rows = collect($lines)->skip(1)->filter(fn (string $line): bool => trim($line, " ;,\t") !== '')
            ->mapWithKeys(function (string $line, int $index) use ($delimiter, $header, $columns): array {
                $values = str_getcsv($line, $delimiter, '"', '');
                $row = array_combine($header, array_slice(array_pad($values, count($header), null), 0, count($header)));

                return [$index + 1 => collect($columns)->mapWithKeys(fn (string $column): array => [$column => trim((string) ($row[$column] ?? '')) ?: (($row[$column] ?? null) === '0' ? '0' : null)])->all()];
            });

        throw_if($rows->isEmpty() || $rows->count() > 2000, ValidationException::withMessages(['file' => __('The file must have between 1 and 2000 records.')]));

        return $rows;
    }

    /** @param array<string, ?string> $row */
    private function vehicle(array $row): ?Vehicle
    {
        $row['plate'] = str($row['plate'])->upper()->replace(' ', '')->value() ?: null;
        $row['company_id'] = Company::whereRaw('lower(name) = ?', [mb_strtolower((string) $row['company'])])->value('id');

        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', (string) $row['warranty_until_date'], $date)) {
            $row['warranty_until_date'] = sprintf('%04d-%02d-%02d', $date[3], $date[2], $date[1]);
        }

        // Acepta el código o el nombre traducido de la categoría.
        $category = collect(AssetCategoryEnum::cases())->first(fn (AssetCategoryEnum $category): bool => in_array(mb_strtolower((string) $row['category']), [mb_strtolower($category->value), mb_strtolower($category->label())], true));
        $row['category'] = $category?->value ?? $row['category'];
        $row['meter_type'] = ($category?->defaultMeter() ?? MeterTypeEnum::Km)->value;
        $row['current_km'] = $row['meter_type'] === MeterTypeEnum::None->value ? '0' : $row['current_km'];

        $status = collect(OperationalStatusEnum::cases())->first(fn (OperationalStatusEnum $status): bool => in_array(mb_strtolower((string) $row['operational_status']), [mb_strtolower($status->value), mb_strtolower($status->label())], true));
        $row['operational_status'] = $status?->value ?? $row['operational_status'] ?? OperationalStatusEnum::Operative->value;
        $row['engine_type_id'] = $row['engine_type'] ? EngineType::findByName($row['engine_type'])?->id ?? 0 : null;

        $ownership = collect(OwnershipEnum::cases())->first(fn (OwnershipEnum $case): bool => in_array(mb_strtolower((string) $row['ownership']), [mb_strtolower($case->value), mb_strtolower($case->label())], true));
        $row['ownership'] = $ownership?->value ?? $row['ownership'] ?? OwnershipEnum::Internal->value;

        $data = Validator::make($row, [
            'ownership' => ['required', Rule::enum(OwnershipEnum::class)],
            'engine_type_id' => ['nullable', 'exists:engine_types,id'],
            'vin' => ['nullable', 'string', 'max:20'],
            'engine_number' => ['nullable', 'string', 'max:40'],
            'model' => ['nullable', 'string', 'max:60'],
            'unit_code' => ['nullable', 'string', 'max:20'],
            'operational_status' => ['required', Rule::enum(OperationalStatusEnum::class)],
            'category' => ['nullable', Rule::enum(AssetCategoryEnum::class)],
            'meter_type' => ['required'],
            'description' => ['nullable', 'string', 'max:150'],
            'plate' => ['required', 'string', 'max:15'],
            'company_id' => ['required'],
            'current_km' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'warranty_until_date' => ['nullable', 'date_format:Y-m-d'],
            'warranty_until_km' => ['nullable', 'integer', 'min:0', 'max:4000000000'],
        ], attributes: ['engine_type_id' => __('Engine type'), 'plate' => __('Plate'), 'company_id' => __('Company'), 'current_km' => __('Current meter reading'), 'category' => __('Category')])->validate();

        return Vehicle::where('plate', $data['plate'])->exists() ? null : Vehicle::create($data);
    }

    /** @param array<string, ?string> $row */
    private function item(array $row): ?Item
    {
        // Acepta el código o el nombre traducido del tipo.
        $type = collect(ItemTypeEnum::cases())->first(fn (ItemTypeEnum $type): bool => in_array(mb_strtolower((string) $row['type']), [mb_strtolower($type->value), mb_strtolower($type->label())], true));
        $row['type'] = $type?->value;
        $integer = ['nullable', 'integer', 'min:0', 'max:4000000000'];

        $data = Validator::make($row, [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(ItemTypeEnum::class)],
            'unit' => ['required', 'string', 'max:20'],
            'lifespan_km' => $integer,
            'lifespan_days' => $integer,
            'warning_km' => $integer,
            'warning_days' => $integer,
        ], attributes: ['name' => __('Name'), 'type' => __('Type'), 'unit' => __('Unit')])->validate();

        return Item::whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])->exists() ? null : Item::create($data);
    }

    private function section(Request $request): PortalSectionEnum
    {
        return PortalSectionEnum::from(str($request->route()->getName())->before('.')->value());
    }
}
