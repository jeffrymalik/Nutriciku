<?php

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Menu;
use App\Services\OperationalCalendar;

/** Menghitung harga checkout. Harga dari klien tidak pernah dipakai. */
class QuoteCheckout
{
    public function __construct(private OperationalCalendar $calendar) {}

    /**
     * @param  list<array{date: string, slot: string, items: list<array{menu_id: int, qty: int}>}>  $deliveries
     */
    public function handle(Address $address, array $deliveries): array
    {
        $this->assertDeliverable($address);

        $menus = Menu::where('is_active', true)
            ->findMany(collect($deliveries)->pluck('items')->flatten(1)->pluck('menu_id')->unique())
            ->keyBy('id');
        $seen = [];
        $lines = [];

        foreach ($deliveries as $delivery) {
            $this->calendar->assertOpen($delivery['date']);

            if (! in_array($delivery['slot'], $this->calendar->slotKeys(), true)) {
                throw new BusinessRuleException('Slot pengiriman tidak tersedia.');
            }

            $key = $delivery['date'].'|'.$delivery['slot'];
            if (isset($seen[$key])) {
                throw new BusinessRuleException('Gabungkan menu untuk tanggal dan slot yang sama.');
            }
            $seen[$key] = true;

            $items = collect($delivery['items'])
                ->groupBy('menu_id')
                ->map(function ($rows, $menuId) use ($menus) {
                    $menu = $menus->get($menuId) ?? throw new BusinessRuleException('Ada menu yang sudah tidak tersedia.');

                    return ['menu_id' => $menu->id, 'menu_name' => $menu->name, 'price' => $menu->price, 'qty' => (int) $rows->sum('qty')];
                })
                ->sortBy('menu_id')->values()->all();

            $lines[] = [
                'date' => $delivery['date'],
                'slot' => $delivery['slot'],
                'items' => $items,
                'subtotal' => array_sum(array_map(fn ($i) => $i['price'] * $i['qty'], $items)),
                'shipping_fee' => $address->zone->fee,
            ];
        }

        usort($lines, fn ($a, $b) => [$a['date'], $a['slot']] <=> [$b['date'], $b['slot']]);
        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $shipping = array_sum(array_column($lines, 'shipping_fee'));

        return [
            'deliveries' => $lines,
            'subtotal' => $subtotal,
            'shipping_total' => $shipping,
            'total' => $subtotal + $shipping,
            'expires_at' => $this->calendar->paymentDeadline($lines[0]['date']),
        ];
    }

    public function assertDeliverable(Address $address): void
    {
        if (! $address->zone?->is_active) {
            throw new BusinessRuleException('Alamat ini di luar area pengiriman Nutriciku.');
        }
    }
}
