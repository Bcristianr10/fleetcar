<?php

namespace App\Http\Controllers;

use App\Actions\Notifier;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Jobs\SendWebPush;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Notificación de prueba: se envía al momento, sin cola, e informa el resultado de cada canal. */
class TestNotificationController extends Controller
{
    public function create(): View
    {
        return view('admin.test-notification', [
            'users' => User::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'channels' => $this->channels(),
        ]);
    }

    public function store(Request $request, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('active', true)],
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:300'],
            'channels' => ['required', 'array'],
            'channels.*' => [Rule::in(array_keys($this->channels()))],
        ], attributes: ['user_id' => __('Recipient'), 'title' => __('Title'), 'body' => __('Message'), 'channels' => __('Channels')]);

        $user = User::findOrFail($data['user_id']);
        $alert = $notifier->type(AlertTypeEnum::Test)->alerts()->create([
            'entity' => 'users',
            'entity_id' => $user->id,
            'message' => str("{$data['title']}: {$data['body']}")->limit(497)->value(),
            'status' => AlertStatusEnum::Triggered,
            'created_on' => now(),
            'triggered_at' => now(),
        ]);

        $results = collect($data['channels'])->map(function (string $channel) use ($user, $alert, $data): array {
            try {
                return match ($channel) {
                    'app' => $this->sendInApp($user, $alert),
                    'push' => $this->sendPush($user, $alert, $data['title']),
                    'email' => $this->sendEmail($user, $data),
                };
            } catch (Throwable $exception) {
                report($exception);

                return [false, $exception->getMessage()];
            }
        });

        [$sent, $failed] = $results->partition(fn (array $result): bool => $result[0]);

        return to_route('notification-templates.index')
            ->with('success', $sent->pluck(1)->implode(' ') ?: null)
            ->withErrors($failed->pluck(1)->all());
    }

    /** @return array<string, string> */
    private function channels(): array
    {
        return ['app' => __('In the application'), 'push' => __('Device notification'), 'email' => __('Email')];
    }

    /** @return array{bool, string} */
    private function sendInApp(User $user, Alert $alert): array
    {
        $template = $alert->alertType->notificationTemplates()->firstOrCreate(
            ['channel' => ChannelEnum::Push],
            ['subject' => $alert->alertType->name, 'body' => $alert->alertType->name],
        );
        $alert->notificationMessages()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'channel' => ChannelEnum::Push,
            'status' => NotificationStatusEnum::Sent,
            'sent_at' => now(),
        ]);

        return [true, __('Saved in the application notifications.')];
    }

    /** @return array{bool, string} */
    private function sendPush(User $user, Alert $alert, string $title): array
    {
        if (! config('services.webpush.private_key')) {
            return [false, __('The push keys are not configured.')];
        }

        if (! $user->pushSubscriptions()->exists()) {
            return [false, __('This user has not enabled notifications on any device.')];
        }

        $delivered = (new SendWebPush($user, $alert, $title))->handle();

        return [$delivered > 0, __('Device notification sent to :count devices.', ['count' => $delivered])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{bool, string}
     */
    private function sendEmail(User $user, array $data): array
    {
        $destination = $user->channels()->where('channel', ChannelEnum::Email)->value('destination') ?: $user->email;
        Mail::raw($data['body'], fn ($mail) => $mail->to($destination)->subject($data['title']));

        return [true, __('Email sent to :email (mailer: :mailer).', ['email' => $destination, 'mailer' => config('mail.default')])];
    }
}
