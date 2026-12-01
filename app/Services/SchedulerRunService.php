<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SchedulerRun;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SchedulerRunService
{
    /**
     * Bắt đầu hoặc lấy phiên chạy theo command_name + run_key.
     * Trả về null nếu run_key này đã hoàn thành trước đó (đảm bảo idempotent theo ngày/lần chạy).
     *
     * @param  array<string, mixed>  $meta
     */
    public function begin(string $commandName, string $runKey, array $meta = [], bool $allowRerun = false): ?SchedulerRun
    {
        return DB::transaction(function () use ($commandName, $runKey, $meta, $allowRerun): ?SchedulerRun {
            $existing = SchedulerRun::query()
                ->where('command_name', $commandName)
                ->where('run_key', $runKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === 'completed' && ! $allowRerun) {
                    return null;
                }

                if ($existing->status === 'running') {
                    return null;
                }

                $existing->update([
                    'status' => 'running',
                    'meta' => $meta ?: $existing->meta,
                    'started_at' => now(),
                    'finished_at' => null,
                ]);

                return $existing->fresh();
            }

            try {
                return SchedulerRun::query()->create([
                    'command_name' => $commandName,
                    'run_key' => $runKey,
                    'status' => 'running',
                    'meta' => $meta ?: null,
                    'started_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return null;
            }
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function complete(
        SchedulerRun $run,
        int $processed,
        int $skipped,
        int $failed,
        int $durationMs,
        array $meta = [],
    ): SchedulerRun {
        $run->update([
            'status' => $failed > 0 && $processed === 0 ? 'failed' : 'completed',
            'processed_count' => $processed,
            'skipped_count' => $skipped,
            'failed_count' => $failed,
            'duration_ms' => $durationMs,
            'meta' => array_merge($run->meta ?? [], $meta) ?: null,
            'finished_at' => now(),
        ]);

        return $run->fresh();
    }

    public function fail(SchedulerRun $run, string $error, int $durationMs): void
    {
        $run->update([
            'status' => 'failed',
            'failed_count' => $run->failed_count + 1,
            'duration_ms' => $durationMs,
            'meta' => array_merge($run->meta ?? [], ['error' => $error]),
            'finished_at' => now(),
        ]);
    }
}
