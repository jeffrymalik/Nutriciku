<x-filament-panels::page>
    <style>
        .nt { width: 100%; border-collapse: collapse; }
        .nt th, .nt td { padding: .6rem .25rem; text-align: left; border-bottom: 1px solid rgb(128 128 128 / .25); }
        .nt .n { text-align: right; font-variant-numeric: tabular-nums; }
        @media print { .fi-sidebar, .fi-topbar, .fi-header-actions-ctn, .np { display: none !important; } }
    </style>
    <div class="np" style="max-width: 16rem">
        <x-filament::input.wrapper>
            <x-filament::input type="date" wire:model.live="date" aria-label="Tanggal kirim" />
        </x-filament::input.wrapper>
    </div>
    <p>
        <strong>{{ $dateLabel }}</strong>.
        {{ $locked ? 'Sudah lewat cut-off, jumlah porsi final.' : 'Belum lewat cut-off. Jumlah masih bisa berubah dan menu langganan belum masuk.' }}
    </p>
    @forelse ($groups as $slot => $rows)
        <x-filament::section :heading="$slot">
            <table class="nt">
                <thead><tr><th>Menu</th><th class="n">Porsi</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr><td>{{ $row->name }}</td><td class="n">{{ $row->qty }}</td></tr>
                    @endforeach
                    <tr><th>Total</th><th class="n">{{ $rows->sum('qty') }}</th></tr>
                </tbody>
            </table>
        </x-filament::section>
    @empty
        <x-filament::section>Belum ada porsi untuk tanggal ini.</x-filament::section>
    @endforelse
</x-filament-panels::page>
