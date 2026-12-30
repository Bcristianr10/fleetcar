<?php

namespace Tests\Unit;

use App\Enums\RolesEnum;
use App\Helpers\Audit;
use App\Models\AuditLog;
use Tests\TestCase;

class AuditTest extends TestCase
{
    public function test_logs_the_event_with_the_authenticated_user(): void
    {
        $user = $this->userWithRole(RolesEnum::Admin);

        $this->actingAs($user);
        Audit::log('login', 'auth', 'Signed in');

        $log = AuditLog::sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('login', $log->event);
        $this->assertSame('auth', $log->module);
        $this->assertSame('Signed in', $log->description);
    }

    public function test_guests_are_logged_with_user_zero_and_description_is_optional(): void
    {
        Audit::log('login_failed', 'auth');

        $this->assertDatabaseHas('audit_logs', ['user_id' => 0, 'event' => 'login_failed', 'description' => null]);
    }

    public function test_login_actions_leave_an_audit_trail(): void
    {
        $this->userWithRole(RolesEnum::Admin, ['email' => 'a@example.com', 'username' => 'adm', 'password' => 'Secret123']);

        $this->post(route('login.post'), ['login' => 'adm', 'password' => 'bad']);
        $this->post(route('login.post'), ['login' => 'adm', 'password' => 'Secret123']);

        $this->assertSame(['login_failed', 'login'], AuditLog::orderBy('id')->pluck('event')->all());
    }
}
