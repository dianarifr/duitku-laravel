@props(['title', 'subtitle' => ''])

<header class="border-b border-line px-5 pb-6 pt-8">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-baseline gap-2">
            <span class="font-serif text-[21px] font-semibold tracking-tight text-ink">Duitku</span>
            <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">arus kas</span>
        </div>

        <button type="button" onclick="toggleTheme()" class="btn btn-quiet min-h-9 gap-2 px-2.5" title="Ganti tema">
            <span class="theme-light-only"><x-icon name="moon" :size="16" /></span>
            <span class="theme-dark-only"><x-icon name="sun" :size="16" /></span>
        </button>
    </div>

    <div class="mt-6">
        <p class="section-label">{{ $subtitle }}</p>
        <h1 class="mt-1 font-serif text-2xl font-semibold text-ink">{{ $title }}</h1>
    </div>
</header>
