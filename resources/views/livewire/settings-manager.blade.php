@use('App\Support\Currency')

<div class="min-h-screen bg-paper pb-28 font-sans text-ink">
    @if ($feedback !== '')
        <div class="fixed inset-x-0 top-4 z-[130] mx-auto max-w-md px-5" role="status">
            <div
                class="flex items-start justify-between gap-3 border px-3 py-2 text-xs shadow-sm {{ $feedbackType === 'error' ? 'border-danger/40 text-danger' : 'border-pos/40 text-pos' }}"
                style="background-color: var(--color-surface);"
            >
                <span>{{ $feedback }}</span>
                <button type="button" wire:click="dismissFeedback" class="shrink-0 text-muted hover:text-ink" aria-label="Tutup notifikasi">
                    <x-icon name="x" :size="12" :stroke-width="2.5" />
                </button>
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-30 border-b border-line bg-paper px-5 pb-4 pt-8">
        <div class="mb-5 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('dashboard') }}" class="btn btn-icon shrink-0" aria-label="Kembali">
                    <x-icon name="arrow-left" :size="18" :stroke-width="2.5" />
                </a>
                <h1 class="truncate font-serif text-xl font-semibold tracking-tight text-ink">Pengaturan</h1>
            </div>

            @if ($activeTab !== 'profile')
                <button
                    type="button"
                    wire:click="{{ $activeTab === 'list' ? 'openCreateCategory' : 'openCreateRecurring' }}"
                    class="btn btn-primary min-h-10 w-10 shrink-0 px-0"
                    aria-label="Tambah"
                >
                    <x-icon name="plus" :size="20" :stroke-width="2.5" />
                </button>
            @endif
        </div>

        @if ($activeTab !== 'profile')
            <div class="relative">
                <input
                    type="text"
                    placeholder="Cari..."
                    wire:model.live.debounce.250ms="search"
                    class="field pl-10 font-sans"
                >
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="16" />
                </span>
            </div>
        @endif

        <div class="mt-3 flex border border-line bg-surface p-1">
            <button
                type="button"
                wire:click="setTab('list')"
                class="flex flex-1 items-center justify-center gap-2 py-2.5 font-mono text-[10px] uppercase tracking-[0.08em] transition-colors {{ $activeTab === 'list' ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
            >
                <x-icon name="layout-grid" :size="13" :stroke-width="2.5" />
                Kategori
            </button>
            <button
                type="button"
                wire:click="setTab('recurring')"
                class="flex flex-1 items-center justify-center gap-2 py-2.5 font-mono text-[10px] uppercase tracking-[0.08em] transition-colors {{ $activeTab === 'recurring' ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
            >
                <x-icon name="repeat" :size="13" :stroke-width="2.5" />
                Rutin
            </button>
            <button
                type="button"
                wire:click="setTab('profile')"
                class="flex flex-1 items-center justify-center gap-2 py-2.5 font-mono text-[10px] uppercase tracking-[0.08em] transition-colors {{ $activeTab === 'profile' ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
            >
                <x-icon name="calendar" :size="13" :stroke-width="2.5" />
                Profil
            </button>
        </div>
    </header>

    <div class="p-5">
        @if ($activeTab === 'list')
            <div class="space-y-3">
                @forelse ($categories as $category)
                    @php
                        $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $category->color) === 1
                            ? $category->color
                            : '#6A6152';
                        $budget = (float) $category->budget;
                        $used = (float) ($usedByCategory[$category->id] ?? 0);
                        $rawPercent = $budget > 0 ? ($used / $budget) * 100 : 0;
                        $barWidth = min($rawPercent, 100);
                        $isOver = $budget > 0 && $used > $budget;
                        $barColor = $isOver ? '#b34a32' : (round($rawPercent) > 80 ? '#b07a2a' : $safeColor);
                    @endphp

                    <div wire:key="category-{{ $category->id }}" class="panel p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="icon-box shrink-0" style="background-color: {{ $safeColor }}15; color: {{ $safeColor }};">
                                    {{ $category->icon ?: '📁' }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="truncate text-sm font-semibold uppercase tracking-tight text-ink">{{ $category->name }}</h4>
                                    <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                                        Batas: {{ Currency::rupiah($budget) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                <span class="badge shrink-0 border-0 px-2 py-1 text-[8px] {{ $category->type === 'pemasukan' ? 'bg-pos/10 text-pos' : 'bg-neg/10 text-neg' }}">
                                    {{ $category->type === 'pemasukan' ? 'Masuk' : 'Keluar' }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="openEditCategory('{{ $category->id }}')"
                                    class="btn btn-icon h-8 min-h-8 w-8"
                                    aria-label="Ubah kategori {{ $category->name }}"
                                >
                                    <x-icon name="pencil" :size="13" :stroke-width="2.5" />
                                </button>
                            </div>
                        </div>

                        @if ($category->type === 'pengeluaran' && $budget > 0)
                            <div class="mt-4">
                                <div class="mb-2 flex items-center justify-between px-0.5">
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-mono text-[8px] uppercase tracking-[0.08em] text-muted">Terpakai:</span>
                                        <span class="font-mono text-[10px] tabular-nums {{ $isOver ? 'text-neg' : 'text-ink-soft' }}">
                                            {{ Currency::rupiah($used) }}
                                        </span>
                                    </div>
                                    <span class="font-mono text-[10px] {{ $isOver ? 'text-neg' : 'text-muted' }}">
                                        {{ round($rawPercent) }}%
                                    </span>
                                </div>

                                <div class="h-1.5 w-full overflow-hidden rounded-full border border-line bg-surface-alt">
                                    <div class="h-full rounded-full transition-all duration-1000" style="width: {{ $barWidth }}%; background-color: {{ $barColor }};"></div>
                                </div>
                            </div>
                        @endif

                        <button
                            type="button"
                            wire:click="openDeleteCategory('{{ $category->id }}')"
                            class="mt-4 flex w-full items-center justify-center gap-2 border border-line py-2.5 font-mono text-[9px] uppercase tracking-[0.08em] text-danger transition-colors hover:bg-surface-alt active:scale-[0.99]"
                        >
                            <x-icon name="trash-2" :size="12" :stroke-width="2.5" />
                            Hapus kategori
                        </button>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center gap-3 border border-dashed border-line-strong bg-surface/60 py-16 text-center">
                        <x-icon name="search" :size="28" class="text-muted opacity-40" />
                        <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted">Kategori tidak ditemukan.</p>
                    </div>
                @endforelse
            </div>
        @elseif ($activeTab === 'recurring')
            <div class="space-y-3">
                @forelse ($recurringTransactions as $recurring)
                    @php
                        $categoryColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $recurring->category?->color) === 1
                            ? $recurring->category->color
                            : '#64748B';
                    @endphp

                    <div
                        wire:key="recurring-{{ $recurring->id }}"
                        class="panel flex flex-col p-4 transition-colors hover:border-line-strong {{ $recurring->is_active ? '' : 'opacity-60' }}"
                    >
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="icon-box shrink-0" style="background-color: {{ $categoryColor }}15; color: {{ $categoryColor }};">
                                    @if ($recurring->category?->icon)
                                        {{ $recurring->category->icon }}
                                    @else
                                        <x-icon name="repeat" :size="18" />
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h4 class="truncate text-sm font-semibold uppercase tracking-tight {{ $recurring->is_active ? 'text-ink' : 'text-muted line-through' }}">
                                        {{ $recurring->note }}
                                    </h4>
                                    <p class="truncate font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                                        Tanggal {{ $recurring->billing_date }} • {{ $recurring->category?->name ?? 'Umum' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-start gap-2">
                                <button
                                    type="button"
                                    wire:click="openEditRecurring('{{ $recurring->id }}')"
                                    class="btn btn-icon h-8 min-h-8 w-8"
                                    aria-label="Ubah tagihan rutin {{ $recurring->note }}"
                                >
                                    <x-icon name="pencil" :size="13" :stroke-width="2.5" />
                                </button>

                                <button
                                    type="button"
                                    wire:click="toggleRecurring('{{ $recurring->id }}')"
                                    class="relative h-5 w-10 rounded-full border transition-colors {{ $recurring->is_active ? 'border-accent bg-accent' : 'border-line bg-surface-alt' }}"
                                    aria-label="Aktifkan atau nonaktifkan tagihan rutin"
                                >
                                    <span class="absolute top-1/2 h-3 w-3 -translate-y-1/2 rounded-full bg-paper transition-all {{ $recurring->is_active ? 'left-6' : 'left-1' }}"></span>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4 flex items-end justify-between gap-3">
                            <p class="font-mono text-[8px] uppercase tracking-[0.1em] {{ $recurring->is_active ? 'text-muted' : 'text-muted' }}">
                                {{ $recurring->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                            <p class="font-mono text-sm font-medium tabular-nums {{ $recurring->is_active ? 'text-ink' : 'text-muted' }}">
                                {{ Currency::rupiah($recurring->amount) }}
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="openDeleteRecurring('{{ $recurring->id }}')"
                            class="flex w-full items-center justify-center gap-2 border border-line py-2.5 font-mono text-[9px] uppercase tracking-[0.08em] text-danger transition-colors hover:bg-surface-alt active:scale-[0.99]"
                        >
                            <x-icon name="trash-2" :size="12" :stroke-width="2.5" />
                            Hapus tagihan rutin
                        </button>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center gap-3 border border-dashed border-line-strong bg-surface/60 py-16 text-center">
                        <x-icon name="search" :size="28" class="text-muted opacity-40" />
                        <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted">Tagihan tidak ditemukan.</p>
                    </div>
                @endforelse
            </div>
        @else
            <form wire:submit="savePayday" class="panel space-y-5 p-4">
                <div class="flex items-center gap-3">
                    <div class="icon-box shrink-0" style="background-color: #3B82F615; color: #3B82F6;">
                        <x-icon name="calendar" :size="18" />
                    </div>
                    <div class="min-w-0">
                        <h4 class="truncate text-sm font-semibold uppercase tracking-tight text-ink">Tanggal gajian</h4>
                        <p class="truncate font-mono text-[9px] uppercase tracking-[0.08em] text-muted">Awal siklus keuangan bulanan</p>
                    </div>
                </div>

                <div>
                    <label class="field-label" for="profile-payday">Tanggal gajian</label>
                    <select id="profile-payday" wire:model="payday" class="field cursor-pointer">
                        @for ($day = 1; $day <= 31; $day++)
                            <option value="{{ $day }}">Tanggal {{ $day }}</option>
                        @endfor
                    </select>
                    @error('payday')
                        <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                        Tanggal 29–31 otomatis menyesuaikan bulan yang lebih pendek.
                    </p>
                </div>

                <div class="border border-line bg-surface-alt p-3">
                    <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">Siklus aktif saat ini</p>
                    <p class="mt-1 font-serif text-base font-semibold text-ink">{{ $cycle['label'] }}</p>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="savePayday" class="btn btn-primary w-full">
                    <span wire:loading.remove wire:target="savePayday" class="inline-flex items-center gap-2">
                        <x-icon name="check-circle-2" :size="18" :stroke-width="2.5" />
                        Simpan tanggal gajian
                    </span>
                    <span wire:loading wire:target="savePayday">Menyimpan...</span>
                </button>
            </form>
        @endif
    </div>

    @if ($showCategoryModal)
        <div class="fixed inset-0 z-[110] flex items-end justify-center bg-black/50 p-0 sm:items-center sm:p-4" wire:click.self="closeCategoryModal">
            <div class="custom-scrollbar max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-xs border border-line bg-surface p-6 sm:rounded-xs">
                <div class="mb-6 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="text-accent">
                            <x-icon :name="$editingCategoryId ? 'pencil' : 'sparkles'" :size="18" />
                        </span>
                        <h2 class="font-serif text-xl font-semibold text-ink">
                            {{ $editingCategoryId ? 'Ubah kategori' : 'Kategori baru' }}
                        </h2>
                    </div>
                    <button type="button" wire:click="closeCategoryModal" class="btn btn-icon h-9 min-h-9 w-9" aria-label="Tutup">
                        <x-icon name="x" :size="17" :stroke-width="2.5" />
                    </button>
                </div>

                <form wire:submit="saveCategory" class="space-y-5 text-left">
                    <div class="flex border border-line bg-surface p-1">
                        <button
                            type="button"
                            wire:click="setCategoryType('pengeluaran')"
                            class="flex-1 py-2.5 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $categoryType === 'pengeluaran' ? 'bg-ink text-paper' : 'text-muted' }}"
                        >
                            Pengeluaran
                        </button>
                        <button
                            type="button"
                            wire:click="setCategoryType('pemasukan')"
                            class="flex-1 py-2.5 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $categoryType === 'pemasukan' ? 'bg-ink text-paper' : 'text-muted' }}"
                        >
                            Pemasukan
                        </button>
                    </div>

                    <div class="flex gap-3">
                        <div class="w-1/4">
                            <label class="field-label" for="category-icon">Ikon</label>
                            <input
                                id="category-icon"
                                type="text"
                                wire:model="categoryIcon"
                                class="field text-center text-2xl"
                                maxlength="8"
                                required
                            >
                            @error('categoryIcon')
                                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="w-3/4">
                            <label class="field-label" for="category-name">Nama</label>
                            <input
                                id="category-name"
                                type="text"
                                wire:model="categoryName"
                                placeholder="Contoh: Makan siang"
                                class="field font-sans"
                                required
                            >
                            @error('categoryName')
                                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Warna identitas</label>
                        <div class="mt-2 grid grid-cols-7 gap-2.5">
                            @foreach ($colorOptions as $color)
                                <button
                                    type="button"
                                    wire:click="selectCategoryColor('{{ $color }}')"
                                    class="aspect-square w-full rounded-full transition-all duration-300 {{ $categoryColor === $color ? 'scale-110 ring-2 ring-accent ring-offset-2 ring-offset-surface' : 'scale-100 opacity-50 hover:scale-105 hover:opacity-100' }}"
                                    style="background-color: {{ $color }};"
                                    aria-label="Pilih warna {{ $color }}"
                                ></button>
                            @endforeach
                        </div>
                        @error('categoryColor')
                            <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($categoryType === 'pengeluaran')
                        <div>
                            <label class="field-label" for="category-budget">Budget bulanan</label>
                            <input
                                id="category-budget"
                                type="text"
                                inputmode="numeric"
                                wire:model.live="categoryBudget"
                                placeholder="Rp 0"
                                class="field font-sans"
                            >
                            @error('categoryBudget')
                                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <button type="submit" wire:loading.attr="disabled" wire:target="saveCategory" class="btn btn-primary w-full">
                        <span wire:loading.remove wire:target="saveCategory" class="inline-flex items-center gap-2">
                            <x-icon name="check-circle-2" :size="18" :stroke-width="2.5" />
                            Simpan kategori
                        </span>
                        <span wire:loading wire:target="saveCategory">Menyimpan...</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    @if ($deleteCategoryId)
        <div class="fixed inset-0 z-[120] flex items-center justify-center bg-black/50 p-5" wire:click.self="cancelDeleteCategory">
            <div class="w-full max-w-xs border border-line bg-surface p-6 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-surface-alt text-danger">
                    <x-icon name="trash-2" :size="26" />
                </div>
                <h3 class="mb-2 font-serif text-xl font-semibold text-ink">Hapus kategori?</h3>
                <p class="mb-6 font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted">
                    Kategori akan dihapus dari daftar.
                </p>
                <div class="flex gap-2.5">
                    <button type="button" wire:click="cancelDeleteCategory" class="btn flex-1 text-xs">Batal</button>
                    <button type="button" wire:click="deleteCategory" wire:loading.attr="disabled" wire:target="deleteCategory" class="btn btn-danger flex-1 text-xs">
                        Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showRecurringModal)
        <div class="fixed inset-0 z-[110] flex items-end justify-center bg-black/50 p-0 sm:items-center sm:p-4" wire:click.self="closeRecurringModal">
            <div class="custom-scrollbar max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-xs border border-line bg-surface p-6 sm:rounded-xs">
                <div class="mb-6 flex items-center justify-between gap-3 text-left">
                    <div class="flex items-center gap-2">
                        <span class="text-accent">
                            <x-icon :name="$editingRecurringId ? 'pencil' : 'sparkles'" :size="18" />
                        </span>
                        <h2 class="font-serif text-xl font-semibold text-ink">
                            {{ $editingRecurringId ? 'Ubah tagihan rutin' : 'Tagihan rutin' }}
                        </h2>
                    </div>
                    <button type="button" wire:click="closeRecurringModal" class="btn btn-icon h-9 min-h-9 w-9" aria-label="Tutup">
                        <x-icon name="x" :size="17" :stroke-width="2.5" />
                    </button>
                </div>

                <form wire:submit="saveRecurring" class="space-y-5 text-left">
                    <div>
                        <label class="field-label" for="recurring-note">Nama tagihan</label>
                        <input
                            id="recurring-note"
                            type="text"
                            wire:model="recurringNote"
                            placeholder="Contoh: Internet bulanan"
                            class="field font-sans"
                            required
                        >
                        @error('recurringNote')
                            <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="field-label" for="recurring-amount">Nominal</label>
                            <input
                                id="recurring-amount"
                                type="text"
                                inputmode="numeric"
                                wire:model.live="recurringAmount"
                                class="field font-sans"
                                placeholder="Rp 0"
                                required
                            >
                            @error('recurringAmount')
                                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label" for="recurring-billing-date">Tanggal tagihan</label>
                            <select id="recurring-billing-date" wire:model="recurringBillingDate" class="field cursor-pointer">
                                <option value="" disabled>Pilih tanggal</option>
                                @for ($day = 1; $day <= 31; $day++)
                                    <option value="{{ $day }}">Tanggal {{ $day }}</option>
                                @endfor
                            </select>
                            @error('recurringBillingDate')
                                <p class="mt-1 font-mono text-[10px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Metode</label>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                wire:click="setRecurringPaymentMethod('transfer')"
                                class="flex flex-1 items-center justify-center gap-2 border py-3 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $recurringPaymentMethod === 'transfer' ? 'border-focus bg-surface-alt text-ink' : 'border-line bg-surface text-muted' }}"
                            >
                                <x-icon name="landmark" :size="14" />
                                Transfer
                            </button>
                            <button
                                type="button"
                                wire:click="setRecurringPaymentMethod('cash')"
                                class="flex flex-1 items-center justify-center gap-2 border py-3 font-mono text-[10px] uppercase tracking-[0.06em] transition-colors {{ $recurringPaymentMethod === 'cash' ? 'border-focus bg-surface-alt text-ink' : 'border-line bg-surface text-muted' }}"
                            >
                                <x-icon name="wallet" :size="14" />
                                Cash
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="field-label mb-0">Kategori</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-muted">
                                    <x-icon name="search" :size="10" :stroke-width="2.5" />
                                </span>
                                <input
                                    type="text"
                                    placeholder="Cari..."
                                    wire:model.live.debounce.250ms="recurringCategorySearch"
                                    class="field min-h-8 w-32 py-1.5 pl-7 pr-2 text-[10px]"
                                >
                            </div>
                        </div>

                        <div class="custom-scrollbar grid max-h-44 grid-cols-2 gap-2.5 overflow-y-auto pr-1">
                            @forelse ($categoryOptions as $option)
                                <button
                                    type="button"
                                    wire:click="selectRecurringCategory('{{ $option->id }}')"
                                    class="flex items-center gap-2.5 border p-2.5 transition-colors {{ $recurringCategoryId === $option->id ? 'border-accent bg-surface-alt' : 'border-line bg-surface hover:bg-surface-alt' }}"
                                >
                                    <span class="text-xl">{{ $option->icon ?: '📁' }}</span>
                                    <span class="truncate text-[10px] font-semibold uppercase tracking-tight text-ink-soft">{{ $option->name }}</span>
                                </button>
                            @empty
                                <p class="col-span-2 border border-dashed border-line-strong p-4 text-center font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                                    Kategori tidak ditemukan.
                                </p>
                            @endforelse
                        </div>
                        @error('recurringCategoryId')
                            <p class="font-mono text-[10px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="saveRecurring" class="btn btn-primary w-full">
                        <span wire:loading.remove wire:target="saveRecurring" class="inline-flex items-center gap-2">
                            <x-icon name="check-circle-2" :size="18" :stroke-width="2.5" />
                            Simpan tagihan
                        </span>
                        <span wire:loading wire:target="saveRecurring">Menyimpan...</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    @if ($deleteRecurringId)
        <div class="fixed inset-0 z-[120] flex items-center justify-center bg-black/50 p-5" wire:click.self="cancelDeleteRecurring">
            <div class="w-full max-w-xs border border-line bg-surface p-6 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-surface-alt text-danger">
                    <x-icon name="repeat" :size="26" />
                </div>
                <h3 class="mb-2 font-serif text-xl font-semibold text-ink">Hapus tagihan rutin?</h3>
                <p class="mb-6 font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted">
                    Pengingat bulanan akan dihentikan.
                </p>
                <div class="flex gap-2.5">
                    <button type="button" wire:click="cancelDeleteRecurring" class="btn flex-1 text-xs">Batal</button>
                    <button type="button" wire:click="deleteRecurring" wire:loading.attr="disabled" wire:target="deleteRecurring" class="btn btn-danger flex-1 text-xs">
                        Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
