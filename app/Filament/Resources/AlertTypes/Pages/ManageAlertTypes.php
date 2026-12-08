<?php

namespace App\Filament\Resources\AlertTypes\Pages;

use App\Actions\Notifier;
use App\Enums\AlertTypeEnum;
use App\Filament\Resources\AlertTypes\AlertTypeResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAlertTypes extends ManageRecords
{
    protected static string $resource = AlertTypeResource::class;

    public function mount(): void
    {
        parent::mount();

        collect(AlertTypeEnum::cases())->each(fn (AlertTypeEnum $code) => app(Notifier::class)->type($code));
    }
}
