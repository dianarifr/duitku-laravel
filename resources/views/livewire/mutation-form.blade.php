<div class="min-h-screen bg-paper pb-28 font-sans">
    <div class="border-b border-line border-t-2 border-t-focus bg-surface px-5 pb-6 pt-8">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <a
                    href="{{ $isEditing ? route('laporan') : route('dashboard') }}"
                    class="btn btn-icon shrink-0"
                    aria-label="Kembali"
                >
                    <x-icon name="arrow-left" :size="18" :stroke-width="2.5" />
                </a>
                <div class="flex min-w-0 items-center gap-2">
                    <x-icon name="arrow-left-right" :size="16" class="shrink-0 text-mut" />
                    <h1 class="truncate font-serif text-xl font-semibold tracking-tight text-ink">
                        {{ $isEditing ? 'Ubah mutasi' : 'Mutasi saldo' }}
                    </h1>
                </div>
            </div>

            <div class="flex h-9 w-40 shrink-0 overflow-hidden border border-line bg-surface-alt p-1">
                <button
                    type="button"
                    wire:click="setSource('transfer')"
                    class="relative z-10 flex flex-1 items-center justify-center gap-1 font-mono text-[9px] uppercase tracking-[0.04em] transition-colors {{ $source === 'transfer' ? 'bg-surface text-focus' : 'text-muted' }}"
                >
                    <x-icon name="landmark" :size="10" :stroke-width="2.5" />
                    Bank
                </button>
                <button
                    type="button"
                    wire:click="setSource('cash')"
                    class="relative z-10 flex flex-1 items-center justify-center gap-1 font-mono text-[9px] uppercase tracking-[0.04em] transition-colors {{ $source === 'cash' ? 'bg-surface text-focus' : 'text-muted' }}"
                >
                    <x-icon name="wallet" :size="10" :stroke-width="2.5" />
                    Cash
                </button>
            </div>
        </div>

        <div class="px-0.5">
            <p class="field-label">Nominal mutasi</p>
            <div class="flex items-baseline gap-2">
                <span class="font-serif text-xl font-semibold text-muted">Rp</span>
                <input
                    type="text"
                    inputmode="numeric"
                    placeholder="0"
                    data-currency-input
                    wire:model.blur="amount"
                    autofocus
                    class="w-full bg-transparent font-serif text-4xl font-semibold tracking-tight text-ink outline-none placeholder:text-muted/50"
                >
            </div>
            @error('amount')
                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <form wire:submit="save" class="space-y-7 p-5 pt-6">
        <div class="space-y-2.5">
            <label class="field-label ml-0.5">Pilih kategori</label>
            <div class="custom-scrollbar grid max-h-64 grid-cols-4 gap-2.5 overflow-y-auto p-0.5">
                @forelse ($categories as $category)
                    <button
                        type="button"
                        wire:click="selectCategory('{{ $category->id }}')"
                        class="flex flex-col items-center gap-2 border py-3.5 transition-all {{ $categoryId === $category->id ? 'border-focus bg-surface-alt' : 'border-line bg-surface hover:bg-surface-alt' }}"
                    >
                        <span class="text-2xl">{{ $category->icon }}</span>
                        <span class="w-full truncate px-1.5 text-center font-mono text-[8px] uppercase tracking-[0.04em] {{ $categoryId === $category->id ? 'text-ink' : 'text-muted' }}">
                            {{ $category->name }}
                        </span>
                    </button>
                @empty
                    <a
                        href="{{ route('kategori') }}"
                        class="col-span-4 flex flex-col items-center border border-dashed border-line-strong bg-surface p-8 text-center transition-colors hover:bg-surface-alt active:scale-[0.99]"
                    >
                        <x-icon name="layout-grid" :size="30" class="mb-2 text-muted" />
                        <p class="font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted">
                            Belum ada kategori pemasukan.<br>Ketuk untuk membuat kategori.
                        </p>
                    </a>
                @endforelse
            </div>
            @error('categoryId')
                <p class="font-mono text-[10px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="field-label" for="mutation-date">Tanggal</label>
                <input
                    id="mutation-date"
                    type="date"
                    wire:model="date"
                    class="field"
                >
                @error('date')
                    <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="text-left">
            <label class="field-label" for="mutation-note">Catatan</label>
            <input
                id="mutation-note"
                type="text"
                placeholder="Contoh: tarik tunai"
                wire:model="note"
                class="field font-sans"
            >
            @error('note')
                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="save"
            class="btn mt-2 w-full border-0 bg-focus py-4 text-base font-semibold text-accent-ink hover:bg-focus active:scale-[0.99] disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                <x-icon name="check-circle-2" :size="20" :stroke-width="2.5" />
                {{ $isEditing ? 'Simpan perubahan' : 'Konfirmasi mutasi' }}
            </span>
            <span wire:loading wire:target="save">Memproses...</span>
        </button>

        @if ($isEditing)
            <button
                type="button"
                data-confirm-wire="delete"
                data-confirm-title="Hapus kedua sisi transaksi mutasi ini?"
                data-confirm-message="Catatan ini akan dihapus dari riwayat dan tidak dapat dibatalkan."
                data-confirm-label="Hapus"
                data-confirm-tone="danger"
                class="flex w-full items-center justify-center gap-2 border border-line py-3 font-mono text-[9px] uppercase tracking-[0.08em] text-danger transition-colors hover:bg-surface-alt active:scale-[0.99]"
            >
                <x-icon name="trash-2" :size="12" :stroke-width="2.5" />
                Hapus mutasi
            </button>
        @endif
    </form>
</div>
