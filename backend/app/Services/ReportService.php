<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    /** Omzet = pesanan dibayar dikurangi pengiriman yang dibatalkan. Dihitung per tanggal bayar. */
    public function sales(CarbonInterface $from, CarbonInterface $to): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $orders = Order::with(['deliveries' => fn ($q) => $q->where('status', DeliveryStatus::Cancelled), 'deliveries.items'])
            ->where('status', OrderStatus::Paid)->whereBetween('paid_at', $range)->get();

        $rows = $orders->map(fn (Order $o) => [
            'date' => $o->paid_at->toDateString(),
            'type' => $o->type,
            'user_id' => $o->user_id,
            'net' => $o->total - $o->deliveries->sum(fn (Delivery $d) => $d->shipping_fee + $d->items->sum(fn ($i) => $i->price * $i->qty)),
        ]);

        return [
            'total' => $rows->sum('net'),
            'single' => $rows->where('type', 'satuan')->sum('net'),
            'subscription' => $rows->where('type', 'langganan')->sum('net'),
            'orders' => $rows->count(),
            'customers' => $rows->pluck('user_id')->unique()->count(),
            'daily' => $rows->groupBy('date')->sortKeys()->map(fn ($g, $date) => ['date' => $date, 'orders' => $g->count(), 'total' => $g->sum('net')])->values(),
        ];
    }

    public function topMenus(CarbonInterface $from, CarbonInterface $to, int $limit = 10): Collection
    {
        return $this->items()->whereBetween('deliveries.date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('menu_id')->selectRaw('menu_id, MAX(menu_name) as name, SUM(qty) as qty')
            ->orderByDesc('qty')->limit($limit)->get();
    }

    /** Porsi per menu dan slot untuk dapur. */
    public function kitchen(string $date): Collection
    {
        return $this->items()->where('deliveries.date', $date)
            ->groupBy('slot', 'menu_name')->selectRaw('slot, menu_name as name, SUM(qty) as qty')
            ->orderBy('slot')->orderBy('menu_name')->get();
    }

    private function items()
    {
        return DeliveryItem::query()->join('deliveries', 'deliveries.id', '=', 'delivery_items.delivery_id')
            ->whereNotIn('deliveries.status', [DeliveryStatus::Pending->value, DeliveryStatus::Cancelled->value]);
    }
}
