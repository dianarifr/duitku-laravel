@use('App\Support\Currency')

@if (count($pendingRecurring) > 0)
    <div
        id="recurring-modal"
        class="fixed inset-0 z-[115] flex items-end justify-center bg-black/50"
        onclick="closeRecurringModal()"
    >
        <div class="sheet" onclick="event.stopPropagation()">
            <div class="sheet-handle"></div>

            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <p class="section-label">Pengingat rutin</p>
                    <h2 class="mt-1 font-serif text-xl font-semibold text-ink">Tagihan rutin tersedia</h2>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xs border border-line bg-surface-alt text-accent">
                    <x-icon name="bell" :size="18" />
                </div>
            </div>

            <div class="custom-scrollbar mt-4 max-h-[40vh] space-y-2.5 overflow-y-auto pr-1">
                @foreach ($pendingRecurring as $recurring)
                    <div class="flex items-center justify-between gap-3 border border-line bg-surface-alt/40 p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xs border border-line bg-surface text-xl">
                                {{ $recurring['category']['icon'] ?? '🔔' }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ $recurring['note'] }}</p>
                                <p class="font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                                    {{ Currency::rupiah($recurring['amount']) }}
                                </p>
                            </div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('recurring.pay', $recurring['id']) }}"
                            class="shrink-0"
                            data-confirm
                            data-confirm-title="Catat tagihan ini?"
                            data-confirm-message="{{ $recurring['note'] }} sebesar {{ Currency::rupiah($recurring['amount']) }} akan dicatat sebagai pengeluaran hari ini."
                            data-confirm-label="Ya, catat"
                            data-confirm-tone="primary"
                        >
                            @csrf
                            <button type="submit" class="btn btn-primary min-h-9 shrink-0 gap-1.5 px-3 text-xs">
                                <x-icon name="credit-card" :size="12" :stroke-width="2.5" />
                                Bayar
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <button type="button" onclick="closeRecurringModal()" class="btn mt-5 w-full">
                <x-icon name="x" :size="14" :stroke-width="2.5" />
                Tutup
            </button>
        </div>
    </div>
@endif
