<?php

namespace App\Jobs;

use App\Actions\Notifier;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\NotificationMessage;
use App\Models\SystemSetting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNotification implements ShouldQueue
{
    use Queueable;

    public int $tries;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(public NotificationMessage $message)
    {
        $this->tries = max(1, (int) (SystemSetting::find('notification_retries')?->value ?? 3));
    }

    public function handle(): void
    {
        $message = $this->message;

        if ($message->status !== NotificationStatusEnum::Pending) {
            return;
        }

        $message->update(['attempts' => $this->attempts()]);
        $destination = $message->user->channels()->where(['channel' => ChannelEnum::Email, 'active' => true])->value('destination');

        if (! $destination) {
            return;
        }

        $locale = $message->user->locale;

        Mail::raw(__($message->template->body, locale: $locale)."\n\n".$message->alert->message, fn ($mail) => $mail->to($destination)
            ->subject(__($message->template->subject, locale: $locale)));

        $message->update(['status' => NotificationStatusEnum::Sent, 'sent_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->message->update(['status' => NotificationStatusEnum::Failed]);

        app(Notifier::class)->raise(AlertTypeEnum::NotificationFailed, $this->message, __('Could not send a notification to :user.', ['user' => $this->message->user->name]));
    }
}
