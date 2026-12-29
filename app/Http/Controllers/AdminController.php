<?php

namespace App\Http\Controllers;

use App\Actions\Notifier;
use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\PermissionsEnum;
use App\Enums\PortalSectionEnum;
use App\Enums\RolesEnum;
use App\Models\ActivityLog;
use App\Models\AlertType;
use App\Models\NotificationTemplate;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Usuarios, roles, tipos de alerta, plantillas y configuración: un listado común y el formulario de los catálogos. */
class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $section = $this->section($request);
        $user = $request->user();
        $route = fn (string $action, Model $record): string => route("{$section->value}.{$action}", $record->getRouteKey());

        $this->ensureAlertCatalog($section);

        $columns = match ($section) {
            PortalSectionEnum::Users => [__('Name'), __('Email'), __('Role'), __('Active')],
            PortalSectionEnum::Roles => [__('Role'), __('Permissions'), __('Users')],
            PortalSectionEnum::AlertTypes => [__('Alert type'), __('Notify role'), __('Days of notice'), __('Active')],
            PortalSectionEnum::NotificationTemplates => [__('Alert type'), __('Channel'), __('Subject')],
            PortalSectionEnum::Settings => [__('Setting'), __('Value')],
        };

        $rows = match ($section) {
            PortalSectionEnum::Users => User::with('roles')->orderBy('name')->get()->map(fn (User $record): array => [
                'cells' => [$record->name, $record->email, $record->roles->map(fn (Role $role): string => $this->roleLabel($role->name))->implode(', '), $record->active],
                'name' => $record->name,
                'edit' => $user->can('update', $record) ? $route('edit', $record) : null,
                'delete' => $user->can('delete', $record) ? $route('destroy', $record) : null,
            ]),
            PortalSectionEnum::Roles => Role::withCount(['permissions', 'users'])->orderBy('id')->get()->map(fn (Role $record): array => [
                'cells' => [$this->roleLabel($record->name), $record->permissions_count, $record->users_count],
                'name' => $this->roleLabel($record->name),
                // El administrador conserva todos los permisos y su nombre.
                'edit' => $record->name === RolesEnum::Admin->value ? null : $route('edit', $record),
                'delete' => $record->users_count === 0 && $user->can('delete', $record) ? $route('destroy', $record) : null,
            ]),
            PortalSectionEnum::AlertTypes => AlertType::with('targetRole')->orderBy('id')->get()->map(fn (AlertType $record): array => [
                'cells' => [__($record->name), $this->roleLabel($record->targetRole?->name), $record->lead_days, $record->active],
                'edit' => $route('edit', $record),
            ]),
            PortalSectionEnum::NotificationTemplates => NotificationTemplate::with('alertType')->where('channel', ChannelEnum::Email)->orderBy('alert_type_id')->get()->map(fn (NotificationTemplate $record): array => [
                'cells' => [__($record->alertType->name), $record->channel->label(), $record->subject],
                'edit' => $route('edit', $record),
            ]),
            PortalSectionEnum::Settings => SystemSetting::orderBy('key')->get()->map(fn (SystemSetting $record): array => [
                'cells' => [$this->settingTitle($record->key), in_array($record->key, ['checklist_required', 'signature_required', 'maintenance_by_usage'], true) ? ($record->value === '1' ? __('Yes') : __('No')) : $record->value],
                'edit' => $route('edit', $record),
            ]),
        };

        return view('admin.index', [
            'section' => $section,
            'columns' => $columns,
            'rows' => $rows,
            'headerAction' => $section === PortalSectionEnum::NotificationTemplates
                ? ['actionUrl' => route('notification-templates.test'), 'actionLabel' => __('Send test notification'), 'actionIcon' => 'fa-paper-plane']
                : [],
            'canCreate' => match ($section) {
                PortalSectionEnum::Users => $user->can('create', User::class),
                PortalSectionEnum::Roles => true,
                default => false,
            },
        ]);
    }

    public function create(Request $request): View
    {
        $section = $this->section($request);

        return $this->form($request, $section === PortalSectionEnum::Users ? new User : new Role, $section);
    }

    public function edit(Request $request, string $id): View
    {
        $section = $this->section($request);

        return $this->form($request, $this->find($section, $id), $section);
    }

    public function store(Request $request): RedirectResponse
    {
        $section = $this->section($request);

        return $this->save($request, $section === PortalSectionEnum::Users ? new User : new Role(['guard_name' => 'web']), $section);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $section = $this->section($request);

        return $this->save($request, $this->find($section, $id), $section);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $section = $this->section($request);
        $record = $this->find($section, $id);

        Gate::authorize('delete', $record);

        try {
            DB::transaction(function () use ($record): void {
                if ($record instanceof User) {
                    $record->workshops()->detach();
                }

                $record->delete();
                ActivityLog::record($record, ActivityActionEnum::Other, $record->attributesToArray());
            });
        } catch (QueryException $exception) {
            throw_unless($exception->getCode() === '23000', $exception);

            return back()->withErrors(['record' => __('":name" is already in use and cannot be deleted. Deactivate it instead.', ['name' => $record->name])]);
        }

        return to_route("{$section->value}.index")->with('success', __('Deleted successfully.'));
    }

    private function form(Request $request, Model $record, PortalSectionEnum $section): View
    {
        $this->authorizeRecord($record);

        return view('catalogs.form', [
            'record' => $record,
            'section' => $section,
            'fields' => $this->fields($request, $record),
            'subtitle' => match (true) {
                ! $record->exists => null,
                $record instanceof AlertType => __($record->name),
                $record instanceof NotificationTemplate => __($record->alertType->name),
                $record instanceof SystemSetting => $this->settingTitle($record->key),
                $record instanceof Role => $this->roleLabel($record->name),
                default => $record->name,
            },
        ]);
    }

    private function save(Request $request, Model $record, PortalSectionEnum $section): RedirectResponse
    {
        $this->authorizeRecord($record);

        if ($record instanceof User) {
            $request->merge(['email' => str($request->input('email'))->trim()->lower()->value(), 'username' => str($request->input('username'))->trim()->lower()->value() ?: null]);
        }

        $fields = collect($this->fields($request, $record));
        $data = $request->validate($fields->map(fn (array $field): array => $field['rules'])->all() + $fields
            ->where('type', 'multiple')->mapWithKeys(fn (array $field, string $name): array => ["{$name}.*" => ['integer', Rule::in($field['options']->keys())]])->all(),
            attributes: $fields->map(fn (array $field): string => $field['label'])->all());

        DB::transaction(function () use ($request, $record, $fields, $data): void {
            $isNew = ! $record->exists;
            $old = $isNew ? null : $record->attributesToArray();

            $record->fill($fields->where('type', '!=', 'multiple')
                // La contraseña vacía conserva la actual.
                ->reject(fn (array $field, string $name): bool => $field['type'] === 'password' && blank($data[$name] ?? null))
                ->map(fn (array $field, string $name) => $field['type'] === 'checkbox' ? $request->boolean($name) : ($data[$name] ?? null))
                ->all());

            // Una contraseña puesta por el administrador es temporal.
            if ($record instanceof User && filled($data['password'] ?? null) && ! $record->is($request->user())) {
                $record->must_change_password = true;
            }

            $record->save();

            // Los métodos de Spatie limpian la caché de permisos.
            if ($record instanceof Role && $fields->has('permissions')) {
                $record->syncPermissions(Permission::findMany($data['permissions'] ?? []));
            }

            if ($record instanceof User && $fields->has('roles')) {
                $record->syncRoles(Role::findMany($data['roles'] ?? []));
            }

            if ($record instanceof User && $isNew && $record->roles()->doesntExist()) {
                $record->assignRole(RolesEnum::User->value);
            }

            // La configuración usa clave de texto y la bitácora solo admite ids numéricos.
            if (! $record instanceof SystemSetting) {
                ActivityLog::record($record, $isNew ? ActivityActionEnum::Create : ActivityActionEnum::Update, $old, $record->attributesToArray());
            }
        });

        return to_route("{$section->value}.index")->with('success', __('Saved successfully.'));
    }

    /** Crea los tipos de alerta y la plantilla de correo de cada uno que aún no existan. */
    private function ensureAlertCatalog(PortalSectionEnum $section): void
    {
        if (! in_array($section, [PortalSectionEnum::AlertTypes, PortalSectionEnum::NotificationTemplates], true)) {
            return;
        }

        foreach (AlertTypeEnum::cases() as $code) {
            $type = app(Notifier::class)->type($code);

            // Solo el correo usa plantilla.
            if ($section === PortalSectionEnum::NotificationTemplates) {
                $type->notificationTemplates()->firstOrCreate(['channel' => ChannelEnum::Email], ['subject' => $type->name, 'body' => $type->name]);
            }
        }
    }

    private function authorizeRecord(Model $record): void
    {
        if ($record instanceof User && $record->exists) {
            Gate::authorize('update', $record);
        }

        abort_if($record instanceof Role && $record->name === RolesEnum::Admin->value, 403);
    }

    /** @return array<string, array{label: string, type: string, rules: array<int, mixed>, options: mixed, hint: ?string}> */
    private function fields(Request $request, Model $record): array
    {
        $field = fn (string $label, string $type, array $rules, mixed $options = null, ?string $hint = null): array => compact('label', 'type', 'rules', 'options', 'hint');
        $active = $field(__('Active'), 'checkbox', ['boolean']);
        $user = $request->user();

        return match (true) {
            $record instanceof User => array_filter([
                'name' => $field(__('Name'), 'text', ['required', 'string', 'max:255']),
                'username' => $field(__('Username'), 'text', ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($record->getKey())], null, __('Letters, numbers, dots, dashes and underscores. Left empty, it is taken from the email.')),
                'email' => $field(__('Email'), 'email', ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record->getKey())]),
                'password' => $field(__('Password'), 'password', [Rule::requiredIf(! $record->exists && ! $request->boolean('is_internal')), 'nullable', 'string', 'min:8'], null, $record->exists ? __('Leave empty to keep the current password.') : __('Temporary: the user must change it on first sign-in.')),
                'is_internal' => $field(__('Internal user (Microsoft 365)'), 'checkbox', ['boolean'], null, __('Internal users must use their Microsoft 365 account email.')),
                // Nadie se desactiva ni cambia sus propios roles; solo el administrador asigna roles.
                'active' => $record->is($user) ? null : $active,
                'hourly_cost' => $user->isAdmin() ? $field(__('Internal cost per hour'), 'money', ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999'], null, __('Symbolic rate used to calculate the real cost of each order.')) : null,
                'roles' => $user->isAdmin() && ! $record->is($user) ? $field(__('Role'), 'multiple', ['required', 'array'], $this->roleOptions()) : null,
            ]),
            $record instanceof Role => array_filter([
                'name' => RolesEnum::tryFrom($record->name ?? '') ? null : $field(__('Name'), 'text', ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($record->getKey())]),
                'permissions' => $field(__('Permissions'), 'multiple', ['nullable', 'array'], Permission::orderBy('id')->get()->mapWithKeys(fn (Permission $permission): array => [$permission->id => PermissionsEnum::tryFrom($permission->name)?->label() ?? $permission->name])),
            ]),
            $record instanceof AlertType => [
                'target_role_id' => $field(__('Notify role'), 'select', ['required', Rule::exists('roles', 'id')], $this->roleOptions()),
                'lead_days' => $field(__('Days of notice'), 'integer', ['required', 'integer', 'min:0', 'max:365']),
                'active' => $active,
            ],
            $record instanceof NotificationTemplate => [
                'subject' => $field(__('Subject'), 'text', ['required', 'string', 'max:150']),
                'body' => $field(__('Message'), 'textarea', ['required', 'string', 'max:2000'], null, __('The alert detail is added below this text.')),
            ],
            $record instanceof SystemSetting => ['value' => match ($record->key) {
                'checklist_required', 'signature_required', 'maintenance_by_usage' => $field(__('Value'), 'select', ['required', Rule::in(['0', '1'])], ['1' => __('Yes'), '0' => __('No')]),
                'currency_symbol' => $field(__('Currency'), 'select', ['required', Rule::in(array_keys($this->currencies()))], $this->currencies()),
                default => $field(__('Value'), 'decimal', ['required', 'numeric', 'min:0']),
            }],
        };
    }

    private function section(Request $request): PortalSectionEnum
    {
        return PortalSectionEnum::from(str($request->route()->getName())->before('.')->value());
    }

    private function find(PortalSectionEnum $section, string $id): Model
    {
        return match ($section) {
            PortalSectionEnum::Users => User::findOrFail($id),
            PortalSectionEnum::Roles => Role::findOrFail($id),
            PortalSectionEnum::AlertTypes => AlertType::findOrFail($id),
            PortalSectionEnum::NotificationTemplates => NotificationTemplate::findOrFail($id),
            PortalSectionEnum::Settings => SystemSetting::findOrFail($id),
        };
    }

    private function roleLabel(?string $name): string
    {
        return $name === null ? '—' : (RolesEnum::tryFrom($name)?->label() ?? $name);
    }

    private function roleOptions(): Collection
    {
        return Role::orderBy('id')->get()->mapWithKeys(fn (Role $role): array => [$role->id => $this->roleLabel($role->name)]);
    }

    private function settingTitle(string $key): string
    {
        return match ($key) {
            'max_daily_km' => __('Maximum km per day'),
            'warranty_warning_km' => __('Warranty warning (km before the limit)'),
            'notification_retries' => __('Notification retries'),
            'gps_max_accuracy_m' => __('Maximum GPS accuracy (meters)'),
            'checklist_required' => __('Checklists required'),
            'signature_required' => __('Signature required to close'),
            'maintenance_by_usage' => __('Maintenance also by kilometers or hours'),
            'maintenance_warn_hours' => __('Maintenance early warning (hours before)'),
            'maintenance_warn_km' => __('Maintenance early warning (km before)'),
            'maintenance_warn_days' => __('Maintenance early warning (days before)'),
            'min_evidence_photos' => __('Minimum photos at the end of the work'),
            'expense_approval_amount' => __('Expenses require approval from this amount'),
            'parts_margin_percent' => __('Profit percentage on parts (external equipment)'),
            'currency_symbol' => __('Currency'),
            default => $key,
        };
    }

    /** @return array<string, string> */
    private function currencies(): array
    {
        return [
            '$' => '$ · '.__('Dollar / Peso'),
            '€' => '€ · '.__('Euro'),
            '£' => '£ · '.__('Pound'),
            '¥' => '¥ · '.__('Yen / Yuan'),
            'S/' => 'S/ · '.__('Sol'),
            'Q' => 'Q · '.__('Quetzal'),
            'L' => 'L · '.__('Lempira'),
            'Bs' => 'Bs · '.__('Bolivar / Boliviano'),
            'R$' => 'R$ · '.__('Real'),
            'CHF' => 'CHF · '.__('Swiss franc'),
        ];
    }
}
