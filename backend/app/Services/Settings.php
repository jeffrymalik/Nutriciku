<?php

namespace App\Services;

use App\Models\Setting;

class Settings
{
    public const DEFAULTS = [
        'operational_days' => [1, 2, 3, 4, 5],
        'closed_dates' => [],
        'cutoff_time' => '20:00',
        'payment_minutes' => 60,
        'booking_days_ahead' => 14,
        'slots' => [
            ['key' => 'siang', 'label' => 'Siang', 'start' => '10:00', 'end' => '12:00'],
            ['key' => 'sore', 'label' => 'Sore', 'start' => '16:00', 'end' => '18:00'],
        ],
    ];

    private ?array $values = null;

    public function all(): array
    {
        return $this->values ??= array_merge(self::DEFAULTS, Setting::all()->pluck('value', 'key')->all());
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key];
    }

    public function put(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->values = null;
    }
}
