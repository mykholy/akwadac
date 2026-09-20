<?php

declare(strict_types=1);

namespace App\Domain\Orders\Jobs;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderReconciliationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReconcileOrderJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $orderId,
        public readonly int $attempt = 1
    ) {}

    public function handle(OrderReconciliationService $reconciliationService): void
    {
        $order = Order::find($this->orderId);
        if (! $order) {
            return;
        }

        $reconciliationService->reconcile($order, $this->attempt);
    }
}
