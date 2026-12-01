<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\DailyIncompleteReportMail;
use App\Mail\DailyPlanReminderMail;
use App\Mail\PeriodicSummaryMail;
use App\Mail\TaskAlertMail;
use App\Models\NotificationDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNotificationDeliveryJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $deliveryId,
    ) {}

    public function handle(): void
    {
        $delivery = DB::transaction(function (): ?NotificationDelivery {
            /** @var NotificationDelivery|null $locked */
            $locked = NotificationDelivery::query()
                ->whereKey($this->deliveryId)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return null;
            }

            if (in_array($locked->status, ['sent', 'processing'], true)) {
                return null;
            }

            $locked->update([
                'status' => 'processing',
                'attempts' => $locked->attempts + 1,
            ]);

            return $locked->fresh();
        });

        if ($delivery === null) {
            return;
        }

        $mailable = $this->resolveMailable($delivery);

        try {
            Mail::to($delivery->recipient)->send($mailable);
        } catch (\Throwable $e) {
            $sanitized = $this->sanitizeError($e->getMessage());
            $delivery->update([
                'status' => 'failed',
                'last_error' => $sanitized,
            ]);

            throw $e;
        }

        try {
            $delivery->update([
                'status' => 'sent',
                'sent_at' => now(),
                'last_error' => null,
            ]);
        } catch (\Throwable $dbException) {
            // Email đã gửi qua SMTP nhưng ghi trạng thái DB lỗi -> đánh dấu cảnh báo để đối soát, không gửi lặp lại.
            Log::warning('SMTP đã gửi nhưng cập nhật NotificationDelivery thất bại', [
                'delivery_id' => $delivery->id,
                'error' => $this->sanitizeError($dbException->getMessage()),
            ]);
        }
    }

    private function resolveMailable(NotificationDelivery $delivery): Mailable
    {
        $payload = $delivery->payload_meta ?? [];

        return match ($delivery->type) {
            'daily_plan_reminder' => new DailyPlanReminderMail($payload),
            'daily_incomplete_report' => new DailyIncompleteReportMail($payload),
            'weekly_summary', 'monthly_summary' => new PeriodicSummaryMail($payload),
            default => new TaskAlertMail($payload),
        };
    }

    private function sanitizeError(string $message): string
    {
        $clean = preg_replace('/(password|secret|token|key)=[^\s&]+/i', '$1=[REDACTED]', $message) ?? $message;
        $clean = preg_replace('/:\/\/[^@\s]+@/', '://[REDACTED]@', $clean) ?? $clean;

        return mb_substr($clean, 0, 1000);
    }
}
