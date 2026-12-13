<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class OperationalCalendar
{
    public function __construct(private Settings $settings) {}

    public function isOperational(CarbonInterface|string $date): bool
    {
        $date = CarbonImmutable::parse($date);

        return in_array($date->dayOfWeekIso, array_map('intval', $this->settings->get('operational_days')), true)
            && ! in_array($date->toDateString(), $this->settings->get('closed_dates'), true);
    }

    /** Batas akhir pesan dan bayar untuk sebuah tanggal kirim (H-1). */
    public function cutoffFor(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfDay()->subDay()->setTimeFromTimeString($this->settings->get('cutoff_time'));
    }

    public function isOpen(CarbonInterface|string $date): bool
    {
        return $this->isOperational($date) && now()->lt($this->cutoffFor($date));
    }

    public function assertOpen(CarbonInterface|string $date): void
    {
        $label = CarbonImmutable::parse($date)->locale('id')->translatedFormat('l, j F Y');

        if (! $this->isOperational($date)) {
            throw new BusinessRuleException("Nutriciku tidak mengirim pada {$label}.");
        }

        if (! $this->isOpen($date)) {
            throw new BusinessRuleException("Batas pemesanan untuk {$label} sudah lewat.");
        }
    }

    public function nextOperational(CarbonInterface|string $after): CarbonImmutable
    {
        $date = CarbonImmutable::parse($after)->startOfDay();

        // Batas pengaman bila admin menutup semua hari.
        for ($i = 0; $i < 366; $i++) {
            $date = $date->addDay();

            if ($this->isOperational($date)) {
                return $date;
            }
        }

        throw new BusinessRuleException('Belum ada hari operasional yang tersedia.');
    }

    /** @return list<CarbonImmutable> */
    public function operationalDates(CarbonInterface|string $start, int $count): array
    {
        $date = CarbonImmutable::parse($start)->startOfDay()->subDay();
        $dates = [];

        while (count($dates) < $count) {
            $dates[] = $date = $this->nextOperational($date);
        }

        return $dates;
    }

    /** Tanggal yang masih bisa dipesan. @return list<string> */
    public function openDates(): array
    {
        $dates = [];

        for ($i = 1; $i <= (int) $this->settings->get('booking_days_ahead'); $i++) {
            $date = CarbonImmutable::today()->addDays($i);

            if ($this->isOpen($date)) {
                $dates[] = $date->toDateString();
            }
        }

        return $dates;
    }

    /** Satu jam, atau cut-off terdekat, mana yang lebih dulu. */
    public function paymentDeadline(CarbonInterface|string $earliestDate): CarbonImmutable
    {
        return CarbonImmutable::now()
            ->addMinutes((int) $this->settings->get('payment_minutes'))
            ->min($this->cutoffFor($earliestDate));
    }

    public function slotKeys(): array
    {
        return array_column($this->settings->get('slots'), 'key');
    }

    public function slotLabel(string $key): string
    {
        $slot = collect($this->settings->get('slots'))->firstWhere('key', $key);

        return $slot ? "{$slot['label']} ({$slot['start']}–{$slot['end']})" : $key;
    }
}
