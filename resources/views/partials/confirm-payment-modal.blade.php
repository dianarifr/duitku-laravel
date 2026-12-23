<div
    id="confirm-payment-modal"
    class="fixed inset-0 z-[130] hidden items-center justify-center bg-black/50 p-5"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-payment-title"
    aria-describedby="confirm-payment-description"
    onclick="closeConfirmPayment()"
>
    <div class="w-full max-w-xs border border-line bg-surface p-6 text-center" onclick="event.stopPropagation()">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-surface-alt text-accent">
            <x-icon name="credit-card" :size="26" />
        </div>
        <h3 id="confirm-payment-title" class="mb-2 font-serif text-xl font-semibold text-ink">Catat tagihan ini?</h3>
        <p id="confirm-payment-description" class="mb-6 font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted">
            <span id="confirm-payment-note" class="font-semibold text-ink-soft"></span>
            sebesar
            <span id="confirm-payment-amount" class="font-semibold text-ink-soft"></span>
            akan dicatat sebagai pengeluaran hari ini.
        </p>
        <div class="flex gap-2.5">
            <button type="button" id="confirm-payment-cancel" class="btn flex-1 text-xs">Batal</button>
            <button type="button" id="confirm-payment-submit" class="btn btn-primary flex-1 text-xs">
                Ya, catat
            </button>
        </div>
    </div>
</div>
