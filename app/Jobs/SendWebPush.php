<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Notificación en la pantalla del dispositivo. El aviso dentro de la app ya quedó guardado. */
class SendWebPush implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $user, public Alert $alert) {}

    public function handle(): void
    {
        $webPush = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]]);
        $payload = json_encode([
            'title' => __($this->alert->alertType->name, locale: $this->user->locale),
            'body' => $this->alert->message,
            'url' => route('notifications.index', absolute: false),
        ]);

        $this->user->pushSubscriptions->each(fn (PushSubscription $subscription) => $webPush->queueNotification(Subscription::create([
            'endpoint' => $subscription->endpoint,
            'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
            'contentEncoding' => 'aes128gcm',
        ]), $payload));

        foreach ($webPush->flush() as $report) {
            // El navegador retiró el permiso o desinstaló la app.
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
            }
        }
    }
}
