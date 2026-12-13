<?php

use App\Actions\CancelOrder;
use App\Actions\GenerateSubscriptionDeliveries;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('orders:expire', function (CancelOrder $cancel) {
    $orders = Order::where('status', OrderStatus::Pending)->where('expires_at', '<=', now())->get();
    $orders->each(fn (Order $order) => $cancel->expire($order));
    $this->info("{$orders->count()} pesanan kedaluwarsa.");
})->purpose('Batalkan pesanan yang melewati batas bayar');

Artisan::command('subscriptions:generate', function (GenerateSubscriptionDeliveries $generate) {
    $this->info($generate->handle().' pengiriman langganan dibuat.');
})->purpose('Buat pengiriman langganan yang sudah lewat cut-off');

Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();
// Idempoten, jadi dijalankan berkala: tetap benar walau jam cut-off diubah atau server sempat mati.
Schedule::command('subscriptions:generate')->everyFiveMinutes()->withoutOverlapping();
