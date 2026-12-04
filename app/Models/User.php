<?php

namespace App\Models;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'active', 'is_internal', 'azure_id', 'sso_provider'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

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
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->password)) {
                $user->password = Str::random(32);
            }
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

    public static function findByEmail(string $email): ?self
    {
        return static::whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RolesEnum::Admin->value);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->active && $this->can(PermissionsEnum::AccessAdminPanel->value);
    }

    public function homePath(): string
    {
        return $this->canAccessPanel(filament()->getPanel('admin')) ? '/admin' : '/requests';
    }
}
