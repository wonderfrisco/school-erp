<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Scheduled texts and emails to parents stay off until the school turns them on; parents can't open staff PTA pages. */
class ScheduledParentMessagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> the scheduled jobs whose conditions pass now */
    private function running(): array
    {
        return collect(app(Schedule::class)->events())->filter(fn ($e) => $e->filtersPass($this->app))
            ->map(fn ($e) => (string) ($e->command ?: $e->description))->values()->all();
    }

    public function test_parent_messages_are_held_back_unless_switched_on(): void
    {
        config(['school-erp.scheduler.message_parents' => false]);
        $on = implode("\n", $this->running());
        foreach (['pta:meeting-reminders', 'pta:instalment-reminders', 'attendance:alerts', 'library:send-overdue-reminders', 'SendFeeReminderJob', 'SendBirthdayMessagesJob', 'MarkOverdueTranchesJob', 'SendWeeklyAttendanceDigestJob'] as $job) {
            $this->assertStringNotContainsString($job, $on, $job.' should be held back');
        }
        $this->assertStringContainsString('visitors:auto-checkout', $on);
        $this->assertStringContainsString('sms:sync-delivery', $on);

        config(['school-erp.scheduler.message_parents' => true]);
        $this->assertStringContainsString('pta:instalment-reminders', implode("\n", $this->running()));
    }

    public function test_parents_cannot_open_staff_pta_pages(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true]);
        $parent->assignRole('parent_guardian');
        $this->assertFalse($parent->can('view_pta'));
        $this->actingAs($parent, 'web')->get(route('admin.pta.members'))->assertStatus(403);
    }
}
