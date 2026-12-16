<?php

namespace App\Enums;

use App\Models\User;
use Illuminate\Support\Collection;

/** Entrada de menú que agrupa varias secciones en una pantalla intermedia. */
enum PortalGroupEnum: string
{
    case Fleet = 'fleet';
    case Purchasing = 'purchasing';
    case Catalogs = 'catalogs';
    case Decisions = 'decisions';
    case Administration = 'administration';

    public function label(): string
    {
        return match ($this) {
            self::Decisions => __('Decisions'),
            self::Fleet => __('Fleet'),
            self::Purchasing => __('Purchasing'),
            self::Catalogs => __('Catalogs'),
            self::Administration => __('Administration'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Decisions => __('Everything waiting for your approval or review.'),
            self::Fleet => __('Equipment, maintenance and loans.'),
            self::Purchasing => __('Purchase orders, receipts and inventory.'),
            self::Catalogs => __('Base data used across the system.'),
            self::Administration => __('Users, roles, permissions and settings.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Decisions => 'fa-clipboard-check',
            self::Fleet => 'fa-truck',
            self::Purchasing => 'fa-cart-shopping',
            self::Catalogs => 'fa-folder-open',
            self::Administration => 'fa-user-gear',
        };
    }

    /** @return Collection<int, PortalSectionEnum> */
    public function sectionsFor(User $user): Collection
    {
        return PortalSectionEnum::visibleTo($user)->filter(fn (PortalSectionEnum $section): bool => $section->group() === $this)->values();
    }

    public function pendingCount(): int
    {
        return $this->sectionsFor(auth()->user())->sum(fn (PortalSectionEnum $section): int => $section->pendingCount());
    }

    public function url(): string
    {
        return route('menu.show', $this);
    }

    public function isActive(): bool
    {
        return url()->current() === $this->url()
            || collect(PortalSectionEnum::cases())->contains(fn (PortalSectionEnum $section): bool => $section->group() === $this && $section->isActive());
    }
}
