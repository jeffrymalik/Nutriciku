<?php

namespace App\Filament\Widgets;

use App\Enums\DeliveryStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Delivery;
use App\Models\Subscription;
use App\Services\ReportService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $active = fn () => Delivery::whereNotIn('status', [DeliveryStatus::Pending, DeliveryStatus::Cancelled]);
        $unassigned = Delivery::whereNull('courier_id')
            ->whereIn('status', [DeliveryStatus::Paid, DeliveryStatus::Processing])
            ->whereDate('date', '<=', today()->addDay())->count();
        $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
        $report = app(ReportService::class);

        return [
            Stat::make('Pengiriman hari ini', $active()->whereDate('date', today())->count()),
            Stat::make('Pengiriman besok', $active()->whereDate('date', today()->addDay())->count()),
            Stat::make('Belum ditugaskan', $unassigned)->description('Sampai besok')->color($unassigned ? 'danger' : 'success'),
            Stat::make('Omzet hari ini', $rp($report->sales(today(), today())['total'])),
            Stat::make('Omzet bulan ini', $rp($report->sales(today()->startOfMonth(), today())['total'])),
            Stat::make('Langganan aktif', Subscription::where('status', SubscriptionStatus::Active)->count()),
        ];
    }
}
