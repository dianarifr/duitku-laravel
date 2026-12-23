@if (session('success') || session('error'))
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[130] mx-auto max-w-md px-5">
        <div class="border px-3 py-2 text-xs shadow-sm {{ session('error') ? 'border-danger/40 bg-danger/10 text-danger' : 'border-pos/40 bg-pos/10 text-pos' }}" style="background-color: var(--color-surface);">
            {{ session('success') ?? session('error') }}
        </div>
    </div>
@endif
