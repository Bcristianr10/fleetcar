<?php

namespace App\Filament\Resources\NotificationTemplates\Pages;

use App\Actions\Notifier;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Filament\Resources\NotificationTemplates\NotificationTemplateResource;
use Filament\Resources\Pages\ManageRecords;

class ManageNotificationTemplates extends ManageRecords
{
    protected static string $resource = NotificationTemplateResource::class;

    /** Solo el correo usa plantilla; se crea la de cada tipo de alerta. */
    public function mount(): void
    {
        parent::mount();

        foreach (AlertTypeEnum::cases() as $code) {
            $type = app(Notifier::class)->type($code);
            $type->notificationTemplates()->firstOrCreate(['channel' => ChannelEnum::Email], ['subject' => $type->name, 'body' => $type->name]);
        }
    }
}
