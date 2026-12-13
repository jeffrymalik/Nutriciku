@php $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'); @endphp
<x-filament-panels::page>
    <style>
        .nt { width: 100%; border-collapse: collapse; }
        .nt th, .nt td { padding: .6rem .25rem; text-align: left; border-bottom: 1px solid rgb(128 128 128 / .25); }
        .nt .n { text-align: right; font-variant-numeric: tabular-nums; }
        .ng { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .ng strong { display: block; font-size: 1.35rem; }
    </style>
    <div style="display: flex; gap: .75rem; flex-wrap: wrap; align-items: center">
        <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" aria-label="Dari tanggal" /></x-filament::input.wrapper>
        <span>sampai</span>
        <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="to" aria-label="Sampai tanggal" /></x-filament::input.wrapper>
        @error('to') <span style="color: #b3261e">{{ $message }}</span> @enderror
    </div>
    <div class="ng">
        @foreach (['Omzet bersih' => $rp($sales['total']), 'Pembelian satuan' => $rp($sales['single']), 'Langganan' => $rp($sales['subscription']), 'Pesanan dibayar' => $sales['orders'], 'Pelanggan aktif' => $sales['customers']] as $label => $value)
            <x-filament::section>{{ $label }}<strong>{{ $value }}</strong></x-filament::section>
        @endforeach
    </div>
    <p>Omzet dihitung dari tanggal bayar, termasuk ongkir, dan sudah dikurangi pengiriman yang dibatalkan. Langganan yang dibatalkan tidak dihitung.</p>
    <x-filament::section heading="Penjualan harian">
        <table class="nt">
            <thead><tr><th>Tanggal</th><th class="n">Pesanan</th><th class="n">Omzet</th></tr></thead>
            <tbody>
                @forelse ($sales['daily'] as $d)
                    <tr><td>{{ $d['date'] }}</td><td class="n">{{ $d['orders'] }}</td><td class="n">{{ $rp($d['total']) }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada penjualan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>
    <x-filament::section heading="Menu terlaris" description="Berdasarkan tanggal kirim.">
        <table class="nt">
            <thead><tr><th>Menu</th><th class="n">Porsi</th></tr></thead>
            <tbody>
                @forelse ($top as $m)
                    <tr><td>{{ $m->name }}</td><td class="n">{{ $m->qty }}</td></tr>
                @empty
                    <tr><td colspan="2">Belum ada porsi terkirim pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
