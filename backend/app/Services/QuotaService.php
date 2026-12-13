<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\MenuSchedule;
use Carbon\CarbonInterface;

/** Semua metode harus dipanggil di dalam transaksi database. */
class QuotaService
{
    public function reserve(int $menuId, CarbonInterface|string $date, int $qty): void
    {
        $schedule = $this->lock($menuId, $date);

        if (! $schedule || ! $schedule->menu->is_active) {
            throw new BusinessRuleException('Ada menu yang tidak tersedia pada tanggal yang dipilih.');
        }

        if ($schedule->quota !== null && $schedule->reserved + $qty > $schedule->quota) {
            throw new BusinessRuleException("Sisa porsi {$schedule->menu->name} tidak cukup (tersisa {$schedule->remaining()}).");
        }

        $schedule->increment('reserved', $qty);
    }

    public function release(int $menuId, CarbonInterface|string $date, int $qty): void
    {
        $schedule = $this->lock($menuId, $date);
        $schedule?->update(['reserved' => max(0, $schedule->reserved - $qty)]);
    }

    private function lock(int $menuId, CarbonInterface|string $date): ?MenuSchedule
    {
        $date = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return MenuSchedule::with('menu')->where('menu_id', $menuId)->where('date', $date)->lockForUpdate()->first();
    }
}
