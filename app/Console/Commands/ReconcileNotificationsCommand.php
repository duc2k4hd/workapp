<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;

class ReconcileNotificationsCommand extends Command
{
    protected $signature = 'workapp:reconcile-notifications';

    protected $description = 'Đối soát hàng đợi email bị rơi hoặc kẹt trạng thái processing';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $res = $dispatcher->reconcileDeliveries();
        $this->info("Đối soát thông báo: đẩy lại {$res['requeued_pending']} pending, đánh dấu unknown {$res['marked_unknown']}.");

        return self::SUCCESS;
    }
}
