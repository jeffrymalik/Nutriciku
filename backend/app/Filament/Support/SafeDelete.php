<?php

namespace App\Filament\Support;

use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/** Data yang masih dipakai transaksi tidak bisa dihapus. Tampilkan alasannya, bukan error 500. */
class SafeDelete
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Model $record): bool {
                try {
                    return (bool) $record->delete();
                } catch (QueryException) {
                    return false;
                }
            })
            ->failureNotificationTitle('Tidak bisa dihapus karena masih dipakai. Nonaktifkan saja.');
    }
}
