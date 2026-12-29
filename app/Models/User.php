<?php

namespace App\Models;

use App\Enums\PortalSectionEnum;
use App\Enums\RolesEnum;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'active', 'is_internal', 'azure_id', 'sso_provider', 'locale', 'hourly_cost', 'username', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, OAuthenticatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable;

    /** Los roles y permisos son del guard web; el guard api de Passport no los duplica. */
    protected string $guard_name = 'web';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'is_internal' => 'boolean',
            'must_change_password' => 'boolean',
            'hourly_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->password)) {
                $user->password = Str::random(32);
            }

            $user->username = filled($user->username) ? Str::lower($user->username) : static::availableUsername($user->email);
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('email')) {
                $user->azure_id = null;
            }
        });
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function createdPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'created_by');
    }

    public function approvedPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'approved_by');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'received_by');
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'user_id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'mechanic_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'handled_by');
    }

    public function serviceOrderChecklists(): HasMany
    {
        return $this->hasMany(ServiceOrderChecklist::class, 'completed_by_id');
    }

    public function locationEvents(): HasMany
    {
        return $this->hasMany(ServiceOrderLocationEvent::class, 'user_id');
    }

    public function materialReturns(): HasMany
    {
        return $this->hasMany(MaterialReturn::class, 'user_id');
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class, 'user_id');
    }

    public function offlineOperations(): HasMany
    {
        return $this->hasMany(OfflineOperation::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'user_id');
    }

    public function channels(): HasMany
    {
        return $this->hasMany(UserChannel::class, 'user_id');
    }

    public function notificationMessages(): HasMany
    {
        return $this->hasMany(NotificationMessage::class, 'user_id');
    }

    public function requestedVoids(): HasMany
    {
        return $this->hasMany(ServiceOrderVoid::class, 'requested_by_id');
    }

    public function authorizedVoids(): HasMany
    {
        return $this->hasMany(ServiceOrderVoid::class, 'authorized_by_id');
    }

    /** Usuario derivado del correo (antes de la arroba), con un número si ya existe. */
    public static function availableUsername(string $email): string
    {
        $base = Str::of(Str::before($email, '@'))->lower()->replaceMatches('/[^a-z0-9._-]/', '')->limit(30, '')->value() ?: 'user';
        $name = $base;

        for ($i = 2; static::where('username', $name)->exists(); $i++) {
            $name = $base.$i;
        }

        return $name;
    }

    /** Quien ingresa puede escribir su usuario o su correo. */
    public static function findByLogin(string $login): ?self
    {
        $login = Str::lower(trim($login));

        return static::whereRaw('LOWER(username) = ?', [$login])->orWhereRaw('LOWER(email) = ?', [$login])->first();
    }

    public static function findByEmail(string $email): ?self
    {
        return static::whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RolesEnum::Admin->value);
    }

    public function seesAllServiceOrders(): bool
    {
        return $this->hasAnyRole([RolesEnum::Admin->value, RolesEnum::Office->value, RolesEnum::Approver->value]);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function homePath(): string
    {
        return PortalSectionEnum::visibleTo($this)->first()?->url() ?? '/profile';
    }

    public function registeredExpenses(): HasMany
    {
        return $this->hasMany(ServiceOrderExternalExpense::class, 'registered_by_id');
    }

    public function resolvedExpenses(): HasMany
    {
        return $this->hasMany(ServiceOrderExternalExpense::class, 'resolved_by_id');
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class, 'user_id');
    }

    /** Talleres en los que rota cada mecánico. */
    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'user_workshop');
    }
}
