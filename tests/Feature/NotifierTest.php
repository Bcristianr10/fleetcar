<?php

namespace Tests\Feature;

use App\Actions\Notifier;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Enums\RolesEnum;
use App\Jobs\SendNotification;
use App\Models\Alert;
use App\Models\AlertType;
use App\Models\NotificationMessage;
use App\Models\User;
use App\Models\UserChannel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotifierTest extends TestCase
{
    private Notifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notifier = app(Notifier::class);
    }

    public function test_type_is_created_once_with_the_role_and_lead_days_of_the_code(): void
    {
        $first = $this->notifier->type(AlertTypeEnum::SyncConflict);
        $second = $this->notifier->type(AlertTypeEnum::SyncConflict);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, AlertType::where('code', AlertTypeEnum::SyncConflict->value)->count());
        $this->assertSame(AlertTypeEnum::SyncConflict->targetRole()->value, $first->targetRole->name);
    }

    public function test_raise_creates_a_triggered_alert_and_notifies_the_target_role_and_admins_in_app(): void
    {
        $target = $this->userWithRole(AlertTypeEnum::SyncConflict->targetRole());
        $admin = $this->userWithRole(RolesEnum::Admin);
        $unrelated = $this->userWithRole(RolesEnum::Mechanic);
        $inactive = $this->userWithRole(AlertTypeEnum::SyncConflict->targetRole(), ['active' => false]);
        $entity = User::factory()->create();

        $this->notifier->raise(AlertTypeEnum::SyncConflict, $entity, 'Something happened');

        $alert = Alert::sole();
        $this->assertSame(AlertStatusEnum::Triggered, $alert->status);
        $this->assertSame('users', $alert->entity);
        $recipients = NotificationMessage::where('channel', ChannelEnum::Push)->pluck('user_id')->all();
        $this->assertEqualsCanonicalizing([$target->id, $admin->id], array_unique($recipients));
        $this->assertNotContains($unrelated->id, $recipients);
        $this->assertNotContains($inactive->id, $recipients);
    }

    public function test_an_explicit_recipient_receives_it_alone(): void
    {
        $this->userWithRole(RolesEnum::Admin);
        $recipient = $this->userWithRole(RolesEnum::Mechanic);

        $this->notifier->raise(AlertTypeEnum::SyncResolved, User::factory()->create(), 'Resolved', $recipient);

        $this->assertSame([$recipient->id], NotificationMessage::pluck('user_id')->all());
    }

    public function test_inactive_alert_types_raise_nothing(): void
    {
        $this->notifier->type(AlertTypeEnum::SyncConflict)->update(['active' => false]);

        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), 'Muted');

        $this->assertSame(0, Alert::count());
    }

    public function test_long_messages_are_truncated(): void
    {
        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), str_repeat('a', 900));

        $this->assertLessThanOrEqual(500, strlen(Alert::sole()->message));
    }

    public function test_email_is_queued_only_for_users_with_an_active_email_channel(): void
    {
        Bus::fake();
        $withEmail = $this->userWithRole(RolesEnum::Admin);
        UserChannel::factory()->create(['user_id' => $withEmail->id, 'channel' => ChannelEnum::Email, 'active' => true]);
        $withoutEmail = $this->userWithRole(RolesEnum::Admin);
        UserChannel::factory()->create(['user_id' => $withoutEmail->id, 'channel' => ChannelEnum::Email, 'active' => false]);

        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), 'Mail me');

        Bus::assertDispatchedTimes(SendNotification::class, 1);
        $this->assertDatabaseHas('notification_messages', ['user_id' => $withEmail->id, 'channel' => ChannelEnum::Email->value, 'status' => NotificationStatusEnum::Pending->value]);
        $this->assertDatabaseMissing('notification_messages', ['user_id' => $withoutEmail->id, 'channel' => ChannelEnum::Email->value]);
    }

    public function test_the_failed_notification_alert_is_never_sent_by_email(): void
    {
        Bus::fake();
        $admin = $this->userWithRole(RolesEnum::Admin);
        UserChannel::factory()->create(['user_id' => $admin->id, 'channel' => ChannelEnum::Email, 'active' => true]);

        $this->notifier->raise(AlertTypeEnum::NotificationFailed, User::factory()->create(), 'Could not send');

        Bus::assertNotDispatched(SendNotification::class);
    }

    public function test_send_notification_job_sends_the_mail_and_marks_it_sent(): void
    {
        Mail::fake();
        $admin = $this->userWithRole(RolesEnum::Admin);
        UserChannel::factory()->create(['user_id' => $admin->id, 'channel' => ChannelEnum::Email, 'destination' => 'admin@example.com', 'active' => true]);

        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), 'Mail me');

        $message = NotificationMessage::where('channel', ChannelEnum::Email)->sole();
        $this->assertSame(NotificationStatusEnum::Sent, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->sent_at);
    }

    public function test_job_failure_marks_the_message_failed_and_alerts_the_office(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);
        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), 'x');
        $message = NotificationMessage::where('user_id', $admin->id)->first();

        (new SendNotification($message))->failed(new \RuntimeException('smtp down'));

        $this->assertSame(NotificationStatusEnum::Failed, $message->fresh()->status);
        $this->assertSame(1, Alert::whereHas('alertType', fn ($query) => $query->where('code', AlertTypeEnum::NotificationFailed->value))->count());
    }

    public function test_job_ignores_messages_that_are_no_longer_pending(): void
    {
        Mail::fake();
        $admin = $this->userWithRole(RolesEnum::Admin);
        UserChannel::factory()->create(['user_id' => $admin->id, 'channel' => ChannelEnum::Email, 'active' => true]);
        $this->notifier->raise(AlertTypeEnum::SyncConflict, User::factory()->create(), 'x');
        $message = NotificationMessage::where('channel', ChannelEnum::Email)->sole();

        (new SendNotification($message))->handle();

        Mail::assertNothingSent();
        $this->assertSame(NotificationStatusEnum::Sent, $message->fresh()->status);
    }
}
