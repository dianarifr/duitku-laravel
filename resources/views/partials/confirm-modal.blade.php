<div
    id="confirm-modal"
    class="fixed inset-0 z-[130] hidden items-center justify-center bg-black/50 p-5"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
    aria-describedby="confirm-modal-message"
    onclick="duitkuCloseConfirm()"
>
    <div class="w-full max-w-xs border border-line bg-surface p-6 text-center" onclick="event.stopPropagation()">
        <div id="confirm-modal-icon-primary" class="mx-auto mb-4 h-14 w-14 items-center justify-center rounded-full bg-surface-alt text-accent" style="display: none;">
            <x-icon name="credit-card" :size="26" />
        </div>
        <div id="confirm-modal-icon-danger" class="mx-auto mb-4 h-14 w-14 items-center justify-center rounded-full bg-surface-alt text-danger" style="display: none;">
            <x-icon name="trash-2" :size="26" />
        </div>
        <h3 id="confirm-modal-title" class="mb-2 font-serif text-xl font-semibold text-ink">Konfirmasi</h3>
        <p id="confirm-modal-message" class="mb-6 font-mono text-[10px] uppercase leading-relaxed tracking-[0.06em] text-muted"></p>
        <div class="flex gap-2.5">
            <button type="button" id="confirm-modal-cancel" class="btn flex-1 text-xs">Batal</button>
            <button type="button" id="confirm-modal-confirm" class="btn btn-primary flex-1 text-xs">Ya, lanjutkan</button>
        </div>
    </div>
</div>
