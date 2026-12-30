<?php

namespace App\Jobs;

use App\Enums\ChannelEnum;
use App\Models\Alert;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/** Notificación en la pantalla del dispositivo. El aviso dentro de la app ya quedó guardado. */
class SendWebPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public bool $deleteWhenMissingModels = true;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public User $user, public Alert $alert, public ?string $title = null) {}

    /** El aviso dentro de la app ya quedó guardado: si el push no sale, solo se registra. */
    public function failed(?Throwable $exception): void
    {
        report($exception);
    }

    /** @return int Dispositivos que aceptaron el envío. */
    public function handle(): int
    {
        $webPush = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]]);
        $message = $this->alert->notificationMessages()->where(['user_id' => $this->user->id, 'channel' => ChannelEnum::Push])->latest('id')->first();
        $payload = json_encode([
            'title' => $this->title ?? __($this->alert->alertType->name, locale: $this->user->locale),
            'body' => $this->alert->message,
            'url' => $message ? route('notifications.open', $message, absolute: false) : route('notifications.index', absolute: false),
        ]);

        $this->user->pushSubscriptions->each(fn (PushSubscription $subscription) => $webPush->queueNotification(Subscription::create([
            'endpoint' => $subscription->endpoint,
            'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
            'contentEncoding' => 'aes128gcm',
        ]), $payload));

        $delivered = 0;

        foreach ($webPush->flush() as $report) {
            $delivered += (int) $report->isSuccess();

            // El navegador retiró el permiso o desinstaló la app.
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
            }
        }

        return $delivered;
    }
}
