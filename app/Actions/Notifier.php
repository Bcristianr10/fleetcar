<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Enums\RolesEnum;
use App\Jobs\SendNotification;
use App\Jobs\SendWebPush;
use App\Models\Alert;
use App\Models\AlertType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * Alertas y avisos (flujo 10). El aviso dentro de la aplicación usa el canal PUSH;
 * el correo solo se envía a quien tiene ese canal activo.
 */
class Notifier
{
    public function type(AlertTypeEnum $code): AlertType
    {
        return AlertType::firstOrCreate(['code' => $code->value], [
            'name' => $code->title(),
            'target_role_id' => Role::findOrCreate($code->targetRole()->value)->id,
            'lead_days' => $code->leadDays(),
        ]);
    }

    /** Crea una alerta ya disparada y avisa. Sin destinatario, va al rol del tipo. */
    public function raise(AlertTypeEnum $code, Model $entity, string $message, ?User $recipient = null): void
    {
        $type = $this->type($code);

        if ($type->active === false) {
            return;
        }

        $this->deliver($type->alerts()->create([
            'entity' => $entity->getTable(),
            'entity_id' => $entity->getKey(),
            'message' => str($message)->limit(497)->value(),
            'status' => AlertStatusEnum::Triggered,
            'created_on' => now(),
            'triggered_at' => now(),
        ]), $recipient);
    }

    public function deliver(Alert $alert, ?User $recipient = null): void
    {
        $type = $alert->alertType;
        $recipients = $recipient
            ? collect([$recipient])
            : User::where('active', true)->whereHas('roles', fn ($query) => $query->whereIn('name', [$type->targetRole->name, RolesEnum::Admin->value, ...collect(AlertTypeEnum::tryFrom($type->code)?->alsoNotifies())->map->value->all()]))->get();

        foreach ($recipients as $user) {
            $this->message($alert, $user, ChannelEnum::Push, NotificationStatusEnum::Sent);

            if (config('services.webpush.private_key') && $user->pushSubscriptions()->exists()) {
                SendWebPush::dispatch($user, $alert)->afterCommit();
            }

            // El aviso de un envío fallido no se vuelve a enviar por correo.
            if ($type->code !== AlertTypeEnum::NotificationFailed->value && $user->channels()->where(['channel' => ChannelEnum::Email, 'active' => true])->exists()) {
                SendNotification::dispatch($this->message($alert, $user, ChannelEnum::Email, NotificationStatusEnum::Pending))->afterCommit();
            }
        }
    }

    private function message(Alert $alert, User $user, ChannelEnum $channel, NotificationStatusEnum $status): \App\Models\NotificationMessage
    {
        $template = $alert->alertType->notificationTemplates()->firstOrCreate(
            ['channel' => $channel],
            ['subject' => $alert->alertType->name, 'body' => $alert->alertType->name],
        );

        return $alert->notificationMessages()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'channel' => $channel,
            'status' => $status,
            'sent_at' => $status === NotificationStatusEnum::Sent ? now() : null,
        ]);
    }
}
