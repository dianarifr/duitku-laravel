@php
@endphp

<div id="action-hub" class="fixed inset-0 z-[110] hidden items-end justify-center bg-black/50" onclick="closeActionHub()">
    <div class="sheet" onclick="event.stopPropagation()">
        <div class="sheet-handle"></div>

        <div class="mb-6">
            <p class="section-label">Catat transaksi</p>
            <h3 class="mt-1 font-serif text-xl font-semibold text-ink">Pilih jenis transaksi</h3>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <a href="{{ route('transaksi.baru') }}?type=pengeluaran" class="group flex flex-col items-center gap-2.5">
                <span class="flex h-14 w-14 items-center justify-center rounded-xs border border-line bg-surface-alt text-neg transition-colors group-hover:border-line-strong">
                    <x-icon name="trending-down" :size="22" />
                </span>
                <span class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted transition-colors group-hover:text-ink">Keluar</span>
            </a>

            <a href="{{ route('transaksi.baru') }}?type=pemasukan" class="group flex flex-col items-center gap-2.5">
                <span class="flex h-14 w-14 items-center justify-center rounded-xs border border-line bg-surface-alt text-pos transition-colors group-hover:border-line-strong">
                    <x-icon name="trending-up" :size="22" />
                </span>
                <span class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted transition-colors group-hover:text-ink">Masuk</span>
            </a>

            <a href="{{ route('mutasi.baru') }}" class="group flex flex-col items-center gap-2.5">
                <span class="flex h-14 w-14 items-center justify-center rounded-xs border border-line bg-surface-alt text-mut transition-colors group-hover:border-line-strong">
                    <x-icon name="arrow-left-right" :size="22" />
                </span>
                <span class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted transition-colors group-hover:text-ink">Mutasi</span>
            </a>
        </div>

        <button type="button" onclick="closeActionHub()" class="btn mt-6 w-full">
            <x-icon name="x" :size="14" :stroke-width="2.5" />
            Tutup menu
        </button>
    </div>
</div>
