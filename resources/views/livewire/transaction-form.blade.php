<div class="min-h-screen bg-paper pb-28 font-sans">
    @php
        $isIncome = $type === 'pemasukan';
    @endphp

    <div class="border-b border-line border-t-2 bg-surface px-5 pb-6 pt-8 transition-colors duration-300 {{ $isIncome ? 'border-t-pos' : 'border-t-neg' }}">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <a
                    href="{{ $isEditing ? route('laporan') : route('dashboard') }}"
                    class="btn btn-icon shrink-0"
                    aria-label="Kembali"
                >
                    <x-icon name="arrow-left" :size="18" :stroke-width="2.5" />
                </a>
                <h1 class="truncate font-serif text-xl font-semibold tracking-tight text-ink">
                    {{ $isEditing ? 'Ubah catatan' : ($isIncome ? 'Catat pemasukan' : 'Catat pengeluaran') }}
                </h1>
            </div>

            @if (! $isEditing)
                <div class="flex h-9 w-40 shrink-0 overflow-hidden border border-line bg-surface-alt p-1">
                    <button
                        type="button"
                        wire:click="setType('pengeluaran')"
                        class="relative z-10 flex flex-1 items-center justify-center gap-1 font-mono text-[9px] uppercase tracking-[0.04em] {{ ! $isIncome ? 'bg-surface text-neg' : 'text-muted' }}"
                    >
                        <x-icon name="trending-down" :size="10" :stroke-width="2.5" />
                        Keluar
                    </button>
                    <button
                        type="button"
                        wire:click="setType('pemasukan')"
                        class="relative z-10 flex flex-1 items-center justify-center gap-1 font-mono text-[9px] uppercase tracking-[0.04em] {{ $isIncome ? 'bg-surface text-pos' : 'text-muted' }}"
                    >
                        <x-icon name="trending-up" :size="10" :stroke-width="2.5" />
                        Masuk
                    </button>
                </div>
            @endif
        </div>

        <div class="px-0.5">
            <p class="field-label">Nominal transaksi</p>
            <div class="flex items-baseline gap-2">
                <span class="font-serif text-xl font-semibold text-muted">Rp</span>
                <input
                    type="text"
                    inputmode="numeric"
                    placeholder="0"
                    data-currency-input
                    wire:model.blur="amount"
                    @if (! $isEditing) autofocus @endif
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
            <div class="flex items-center justify-between gap-2 px-0.5">
                <label class="field-label mb-0">Pilih kategori</label>
                @if ($categories->count() > 8)
                    <div class="relative">
                        <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" :size="10" :stroke-width="2.5" />
                        </span>
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="categoryFilter"
                            placeholder="Cari..."
                            class="field min-h-8 w-28 py-1.5 pl-7 pr-2 text-[10px]"
                        >
                    </div>
                @endif
            </div>

            <div class="custom-scrollbar grid max-h-64 {{ $categories->count() > 0 ? 'grid-cols-4' : 'grid-cols-1' }} gap-2.5 overflow-y-auto p-0.5">
                @forelse ($categories as $category)
                    <button
                        type="button"
                        wire:click="selectCategory('{{ $category->id }}')"
                        class="flex flex-col items-center gap-2 border py-3.5 transition-all {{ $categoryId === $category->id ? ($isIncome ? 'border-pos bg-pos/10' : 'border-neg bg-neg/10') : 'border-line bg-surface hover:bg-surface-alt' }}"
                    >
                        <span class="text-2xl">{{ $category->icon }}</span>
                        <span class="w-full truncate px-1.5 text-center font-mono text-[8px] uppercase tracking-[0.04em] {{ $categoryId === $category->id ? ($isIncome ? 'text-pos' : 'text-neg') : 'text-muted' }}">
                            {{ $category->name }}
                        </span>
                    </button>
                @empty
                    <a
                        href="{{ route('kategori') }}"
                        class="flex flex-col items-center border border-dashed border-line-strong bg-surface p-8 text-center transition-colors hover:bg-surface-alt active:scale-[0.99]"
                    >
                        <x-icon name="layout-grid" :size="30" class="mb-2 text-muted" />
                        <p class="font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted">
                            Belum ada kategori {{ $type }}.<br>Ketuk untuk membuat kategori.
                        </p>
                    </a>
                @endforelse
            </div>
            @error('categoryId')
                <p class="font-mono text-[10px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 text-left sm:grid-cols-2">
            <div>
                <label class="field-label" for="transaction-date">Tanggal</label>
                <input
                    id="transaction-date"
                    type="date"
                    wire:model="date"
                    class="field"
                >
                @error('date')
                    <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="field-label">Metode</label>
                <div class="flex gap-2">
                    <button
                        type="button"
                        wire:click="selectPaymentMethod('cash')"
                        class="flex flex-1 items-center justify-center gap-2 border py-3 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $paymentMethod === 'cash' ? 'border-focus bg-surface-alt text-ink' : 'border-line bg-surface text-muted' }}"
                    >
                        <x-icon name="wallet" :size="14" />
                        Cash
                    </button>
                    <button
                        type="button"
                        wire:click="selectPaymentMethod('transfer')"
                        class="flex flex-1 items-center justify-center gap-2 border py-3 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $paymentMethod === 'transfer' ? 'border-focus bg-surface-alt text-ink' : 'border-line bg-surface text-muted' }}"
                    >
                        <x-icon name="landmark" :size="14" />
                        Transfer
                    </button>
                </div>
            </div>
        </div>

        <div class="relative text-left">
            <label class="field-label" for="transaction-note">Catatan</label>
            <input
                id="transaction-note"
                type="text"
                placeholder="Contoh: makan siang"
                wire:model.live.debounce.250ms="note"
                class="field font-sans"
                autocomplete="off"
            >
            @if ($suggestions->count() > 0)
                <div class="absolute z-50 mt-1 w-full overflow-hidden border border-line bg-surface shadow-lg">
                    @foreach ($suggestions as $index => $suggestion)
                        <button
                            type="button"
                            wire:click="applySuggestion({{ $index }})"
                            class="flex w-full items-center gap-2 border-b border-line px-3 py-3 text-left font-mono text-[10px] uppercase text-muted last:border-none hover:bg-surface-alt"
                        >
                            <x-icon name="sparkles" :size="12" class="text-accent" />
                            {{ $suggestion }}
                        </button>
                    @endforeach
                </div>
            @endif
            @error('note')
                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="save"
            class="btn mt-2 w-full border-0 py-4 text-base font-semibold text-accent-ink active:scale-[0.99] {{ $isIncome ? 'bg-pos hover:bg-pos' : 'bg-neg hover:bg-neg' }} disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                <x-icon name="check-circle-2" :size="20" :stroke-width="2.5" />
                {{ $isEditing ? 'Simpan perubahan' : ($isIncome ? 'Simpan pemasukan' : 'Simpan pengeluaran') }}
            </span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </form>
</div>
