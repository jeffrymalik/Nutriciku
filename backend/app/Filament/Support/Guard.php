<?php

namespace App\Filament\Support;

use App\Exceptions\BusinessRuleException;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/** Menjalankan aksi bisnis dan menampilkan hasilnya sebagai notifikasi. */
class Guard
{
    public static function run(callable $action, string $success): void
    {
        try {
            $action();
            Notification::make()->success()->title($success)->send();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** Aksi massal: baris yang melanggar aturan dilewati dan dilaporkan. */
    public static function each(Collection $records, callable $action, string $done): void
    {
        $ok = 0;
        $errors = [];

        foreach ($records as $record) {
            try {
                $action($record);
                $ok++;
            } catch (BusinessRuleException $e) {
                $errors[] = e("{$record->code}: {$e->getMessage()}");
            }
        }

        $note = Notification::make()->title("{$ok} {$done}");

        if ($errors) {
            $note->warning()->body(implode('<br>', array_slice($errors, 0, 5)))->persistent();
        } else {
            $note->success();
        }

        $note->send();
    }
}
