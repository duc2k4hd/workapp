<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Enums\TaskStatus;
use App\Jobs\SendNotificationDeliveryJob;
use App\Mail\DailyIncompleteReportMail;
use App\Mail\DailyPlanReminderMail;
use App\Mail\TaskAlertMail;
use App\Models\NotificationDelivery;
use App\Models\Task;
use App\Models\User;
use App\Services\DailyPlanService;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_plan_reminder_respects_plan_status_dynamic_time_and_idempotency(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'admin@workapp.id.vn',
            'notification_email' => 'notify@workapp.id.vn',
        ]);
        $user->getOrCreateSetting()->update(['daily_plan_reminder_time' => '09:30']);

        Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Việc cần chú ý',
            'scheduled_date' => '2026-12-01',
        ]);

        // Lúc 08:00 chưa đến giờ 09:30 đã đổi trong Settings -> chưa gửi
        $this->artisan('workapp:send-daily-plan-reminders', ['--date' => '2026-12-01 08:00'])->assertExitCode(0);
        Mail::assertNothingSent();

        // Lúc 09:30 -> gửi 1 lần về notification_email; chạy lần 2 lúc 09:35 không gửi trùng
        $this->artisan('workapp:send-daily-plan-reminders', ['--date' => '2026-12-01 09:30'])->assertExitCode(0);
        $this->artisan('workapp:send-daily-plan-reminders', ['--date' => '2026-12-01 09:35'])->assertExitCode(0);

        Mail::assertSent(DailyPlanReminderMail::class, 1);
        Mail::assertSent(DailyPlanReminderMail::class, function (DailyPlanReminderMail $mail): bool {
            $rendered = $mail->render();

            return $mail->hasTo('notify@workapp.id.vn')
                && str_contains($rendered, '01/12/2026')
                && str_contains($rendered, 'https://workapp.id.vn/daily-plan?date=2026-12-01');
        });

        $this->assertDatabaseCount('notification_deliveries', 1);
    }

    public function test_daily_plan_reminder_skips_confirmed_and_rest_day_plans(): void
    {
        Mail::fake();

        $userConfirmed = User::factory()->create();
        $userRest = User::factory()->create();
        $dailyService = app(DailyPlanService::class);

        $p1 = $dailyService->getOrCreateDraft($userConfirmed, '2026-12-01');
        $dailyService->confirm($userConfirmed, $p1);

        $p2 = $dailyService->getOrCreateDraft($userRest, '2026-12-01');
        $dailyService->markRestDay($userRest, $p2);

        $this->artisan('workapp:send-daily-plan-reminders', ['--date' => '2026-12-01 08:00'])->assertExitCode(0);
        Mail::assertNothingSent();
    }

    public function test_daily_incomplete_report_at_2200_sends_one_digest_and_does_not_rollover(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Việc đã xong',
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-12-01',
        ]);
        $incomplete = Task::factory()->create([
            'user_id' => $user->id,
            'title' => 'Việc chưa xong lúc 22h',
            'status' => TaskStatus::InProgress,
            'scheduled_date' => '2026-12-01',
        ]);

        $this->artisan('workapp:send-daily-incomplete-reports', ['--date' => '2026-12-01 22:00'])->assertExitCode(0);

        Mail::assertSent(DailyIncompleteReportMail::class, 1);
        Mail::assertSent(DailyIncompleteReportMail::class, function (DailyIncompleteReportMail $mail): bool {
            $html = $mail->render();

            return str_contains($html, 'Việc chưa xong lúc 22h')
                && str_contains($html, '50%')
                && str_contains($html, 'https://workapp.id.vn/daily-plan?date=2026-12-01');
        });

        // Không được rollover ngay lúc 22:00
        $this->assertSame('2026-12-01', $incomplete->fresh()->scheduled_date?->toDateString());
    }

    public function test_daily_incomplete_report_skips_when_all_tasks_completed(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::Completed,
            'scheduled_date' => '2026-12-01',
        ]);

        $this->artisan('workapp:send-daily-incomplete-reports', ['--date' => '2026-12-01 22:00'])->assertExitCode(0);
        Mail::assertNothingSent();
    }

    public function test_smtp_failure_sanitizes_secrets_and_retry_does_not_duplicate_delivery(): void
    {
        $user = User::factory()->create(['email' => 'admin@workapp.id.vn']);

        $delivery = NotificationDelivery::query()->create([
            'user_id' => $user->id,
            'type' => 'test_email',
            'idempotency_key' => 'retry-test-key',
            'channel' => 'email',
            'recipient' => 'admin@workapp.id.vn',
            'status' => 'pending',
            'attempts' => 0,
            'payload_meta' => ['subject' => 'Test', 'heading' => 'H', 'message' => 'M'],
        ]);

        // Giả lập lỗi SMTP có chứa password=secret trên mailer
        $originalManager = Mail::getFacadeRoot();
        $mock = Mockery::mock($originalManager)->makePartial();
        $mock->shouldReceive('to->send')->once()->andThrow(new \RuntimeException('SMTP auth failed smtp://user:pass@host password=my_secret_pass'));
        Mail::swap($mock);

        try {
            (new SendNotificationDeliveryJob($delivery->id))->handle();
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException) {
            // Expected
        }

        $delivery->refresh();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertStringNotContainsString('my_secret_pass', (string) $delivery->last_error);
        $this->assertStringNotContainsString('user:pass@', (string) $delivery->last_error);

        // Retry thành công -> cùng 1 bản ghi delivery, không tạo trùng
        Mail::swap($originalManager);
        Mail::fake();
        (new SendNotificationDeliveryJob($delivery->id))->handle();
        Mail::assertSent(TaskAlertMail::class, 1);

        $delivery->refresh();
        $this->assertSame('sent', $delivery->status);
        $this->assertSame(2, $delivery->attempts);
        $this->assertNull($delivery->last_error);
        $this->assertDatabaseCount('notification_deliveries', 1);
    }

    public function test_reconciliation_notification_center_and_test_email_endpoint(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        // Test gửi email thử qua Settings
        $this->actingAs($user)
            ->post(route('settings.notifications.test-email'))
            ->assertRedirect(route('settings.index', ['tab' => 'notifications']));

        Queue::assertPushed(SendNotificationDeliveryJob::class, 1);

        // Test pending rơi > 2 phút & processing kẹt > 15 phút
        $stalePending = NotificationDelivery::query()->create([
            'user_id' => $user->id,
            'type' => 'test_email',
            'idempotency_key' => 'stale-pending',
            'channel' => 'email',
            'recipient' => $user->email,
            'status' => 'pending',
            'payload_meta' => [],
        ]);
        $stalePending->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $stuckProcessing = NotificationDelivery::query()->create([
            'user_id' => $user->id,
            'type' => 'test_email',
            'idempotency_key' => 'stuck-processing',
            'channel' => 'email',
            'recipient' => $user->email,
            'status' => 'processing',
            'payload_meta' => [],
        ]);
        $stuckProcessing->forceFill(['updated_at' => now()->subMinutes(20)])->save();

        $res = app(NotificationDispatcher::class)->reconcileDeliveries();
        $this->assertSame(1, $res['requeued_pending']);
        $this->assertSame(1, $res['marked_unknown']);
        $this->assertSame('unknown', $stuckProcessing->fresh()->status);

        // Trung tâm thông báo
        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('Trung Tâm Thông Báo');
        $this->actingAs($user)->post(route('notifications.mark-all-read'))->assertRedirect();
    }
}
