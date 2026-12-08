<?php

namespace App\Filament\Resources\NotificationTemplates\Pages;

use App\Actions\Notifier;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\NotificationStatusEnum;
use App\Jobs\SendWebPush;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')
                ->label(__('Send test notification'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->modalSubmitActionLabel(__('Send'))
                ->schema([
                    Select::make('user_id')->label(__('Recipient'))->required()->searchable()
                        ->options(fn (): array => User::where('active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => auth()->id()),
                    TextInput::make('title')->label(__('Title'))->required()->maxLength(100)->default(__('Test notification')),
                    Textarea::make('body')->label(__('Message'))->required()->maxLength(300),
                    CheckboxList::make('channels')->label(__('Channels'))->required()->default(['app', 'push'])
                        ->options(['app' => __('In the application'), 'push' => __('Device notification'), 'email' => __('Email')]),
                ])
                ->action(fn (array $data) => $this->sendTest($data)),
        ];
    }

    /** Envía al momento, sin cola, y muestra el resultado de cada canal. */
    private function sendTest(array $data): void
    {
        $user = User::findOrFail($data['user_id']);
        $type = app(Notifier::class)->type(AlertTypeEnum::Test);
        $alert = $type->alerts()->create([
            'entity' => 'users',
            'entity_id' => $user->id,
            'message' => str("{$data['title']}: {$data['body']}")->limit(497)->value(),
            'status' => AlertStatusEnum::Triggered,
            'created_on' => now(),
            'triggered_at' => now(),
        ]);

        foreach ($data['channels'] as $channel) {
            try {
                [$sent, $result] = match ($channel) {
                    'app' => $this->sendInApp($user, $alert),
                    'push' => $this->sendPush($user, $alert, $data['title']),
                    'email' => $this->sendEmail($user, $data),
                };
            } catch (Throwable $exception) {
                report($exception);
                [$sent, $result] = [false, $exception->getMessage()];
            }

            Notification::make()->title($result)->{$sent ? 'success' : 'danger'}()->send();
        }
    }

    private function sendInApp(User $user, \App\Models\Alert $alert): array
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

    private function sendPush(User $user, \App\Models\Alert $alert, string $title): array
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

    private function sendEmail(User $user, array $data): array
    {
        $destination = $user->channels()->where('channel', ChannelEnum::Email)->value('destination') ?: $user->email;
        Mail::raw($data['body'], fn ($mail) => $mail->to($destination)->subject($data['title']));

        return [true, __('Email sent to :email (mailer: :mailer).', ['email' => $destination, 'mailer' => config('mail.default')])];
    }
}
