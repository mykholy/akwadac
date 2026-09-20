<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Providers\Models\Provider;
use App\Domain\Wallet\Models\Wallet;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $successfulOrders = Order::where('status', OrderStatus::SUCCESS)->count();
        $successRate = $totalOrders > 0
            ? round(($successfulOrders / $totalOrders) * 100, 1)
            : 100.0;

        $pendingUnknownCount = Order::whereIn('status', [
            OrderStatus::PENDING,
            OrderStatus::UNKNOWN,
            OrderStatus::BALANCE_RESERVED,
            OrderStatus::PROCESSING,
        ])->count();

        $totalWalletBalance = (float) Wallet::sum('available_balance');
        $activeProvidersCount = Provider::where('active', true)->count();
        $totalProvidersCount = Provider::count();

        return [
            Stat::make('إجمالي التجار', (string) Merchant::count())
                ->description('المتاجر المعتمدة بالنظام')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('primary'),

            Stat::make('طلبات اليوم', (string) Order::whereDate('created_at', today())->count())
                ->description("إجمالي كافة الأوقات: {$totalOrders}")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('info'),

            Stat::make('نسبة النجاح التشغيلي', "{$successRate}%")
                ->description("{$successfulOrders} طلب ناجح من أصل {$totalOrders}")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($successRate >= 90 ? 'success' : 'danger'),

            Stat::make('الطلبات المعلقة / غير المحسومة', (string) $pendingUnknownCount)
                ->description('تحت المطابقة والتنفيذ')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingUnknownCount > 0 ? 'warning' : 'success'),

            Stat::make('إجمالي أرصدة المحافظ', number_format($totalWalletBalance, 2).' ج.م')
                ->description('السيولة المتاحة للتجار')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('جاهزية الموردين', "{$activeProvidersCount} / {$totalProvidersCount}")
                ->description('مسارات التوجيه المتاحة')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('success'),
        ];
    }
}
