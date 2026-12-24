@extends('layouts.app')

@section('title', 'Duitku — Dashboard')

@use('App\Support\Currency')

@section('content')
@php
    $summary = $dashboard['summary'];
    $wallet = $dashboard['wallet'];
    $progress = $dashboard['payday_progress'];
    $categories = array_values(array_filter(
        $dashboard['budget_monitoring'],
        fn (array $category) => $category['used'] > 0,
    ));
    $pendingRecurring = $dashboard['pending_recurring'];
@endphp

<div class="min-h-screen bg-paper pb-8 font-sans">
    <header class="border-b border-line px-5 pb-6 pt-8">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-baseline gap-2">
                    <span class="font-serif text-[21px] font-semibold tracking-tight text-ink">Duitku</span>
                    <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">arus kas</span>
                </div>

                <div class="mt-4 flex items-center gap-3">
                    <img src="{{ $user->avatarUrl() }}" alt="Foto profil" class="h-9 w-9 rounded-full border border-line object-cover">
                    <div class="min-w-0">
                        <p class="font-mono text-[9px] uppercase tracking-[0.14em] text-muted">Halo,</p>
                        <p class="max-w-44 truncate text-sm font-semibold capitalize text-ink">{{ $user->name }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" onclick="toggleTheme()" class="btn btn-quiet min-h-9 gap-2 px-2.5" title="Ganti tema">
                    <span class="theme-light-only"><x-icon name="moon" :size="16" /></span>
                    <span class="theme-dark-only"><x-icon name="sun" :size="16" /></span>
                    <span class="hidden font-mono text-[10px] uppercase tracking-[0.08em] sm:inline">
                        <span class="theme-light-only">Gelap</span>
                        <span class="theme-dark-only">Terang</span>
                    </span>
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-quiet min-h-9 gap-1.5 px-2.5" title="Keluar">
                        <x-icon name="log-out" :size="15" />
                        <span class="hidden font-mono text-[10px] uppercase tracking-[0.08em] sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-7">
            <p class="section-label">Saldo keseluruhan</p>
            <h1 class="mt-1.5 font-serif text-4xl font-semibold tracking-tight text-ink tabular-nums">
                {{ Currency::rupiah($summary['total']) }}
            </h1>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="badge">
                    <x-icon name="calendar" :size="11" />
                    Periode: {{ $dashboard['period']['label'] }}
                </span>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-2 gap-3 px-5 pt-5">
        <div class="panel flex flex-col gap-1 p-4">
            <div class="mb-1 flex items-center gap-2">
                <x-icon name="wallet" :size="14" class="text-accent" />
                <span class="font-mono text-[9px] uppercase tracking-[0.14em] text-muted">Cash</span>
            </div>
            <p class="font-mono text-sm font-medium text-ink tabular-nums">{{ Currency::rupiah($wallet['dompet']) }}</p>
        </div>

        <div class="panel flex flex-col gap-1 p-4">
            <div class="mb-1 flex items-center gap-2">
                <x-icon name="landmark" :size="14" class="text-focus" />
                <span class="font-mono text-[9px] uppercase tracking-[0.14em] text-muted">Bank</span>
            </div>
            <p class="font-mono text-sm font-medium text-ink tabular-nums">{{ Currency::rupiah($wallet['bank']) }}</p>
        </div>
    </div>

    <div class="mt-4 px-5">
        @if (! $dashboard['has_input_today'])
            <div class="panel animate-mini-jump relative flex items-center justify-between gap-3 overflow-hidden p-4 motion-reduce:animate-none">
                <span aria-hidden="true" class="animate-pulse absolute inset-y-0 left-0 w-0.5 bg-accent motion-reduce:animate-none"></span>
                <div class="flex min-w-0 items-center gap-3">
                    <div class="icon-box h-10 w-10 shrink-0">
                        <x-icon name="square-pen" :size="18" class="text-accent" />
                    </div>
                    <div class="min-w-0">
                        <p class="section-label leading-none">Pengingat</p>
                        <p class="mt-1 truncate text-xs font-medium text-ink-soft">Belum ada catatan untuk hari ini.</p>
                    </div>
                </div>

                <a href="{{ route('transaksi.baru') }}" class="btn btn-primary min-h-9 shrink-0 px-3 text-xs">
                    Catat
                    <x-icon name="plus" :size="13" :stroke-width="2.5" />
                </a>
            </div>
        @endif
    </div>

    <div class="mt-3 grid grid-cols-2 gap-3 px-5">
        <div class="panel p-4">
            <div class="mb-1 flex items-center gap-1.5">
                <x-icon name="arrow-down-left" :size="12" :stroke-width="2.5" class="text-pos" />
                <p class="font-mono text-[9px] uppercase tracking-[0.12em] text-muted">Masuk</p>
            </div>
            <p class="font-mono text-sm font-medium text-pos tabular-nums">+ {{ Currency::rupiah($summary['income']) }}</p>
        </div>

        <div class="panel p-4">
            <div class="mb-1 flex items-center gap-1.5">
                <x-icon name="arrow-up-right" :size="12" :stroke-width="2.5" class="text-neg" />
                <p class="font-mono text-[9px] uppercase tracking-[0.12em] text-muted">Keluar</p>
            </div>
            <p class="font-mono text-sm font-medium text-neg tabular-nums">- {{ Currency::rupiah($summary['expense']) }}</p>
        </div>
    </div>

    <div class="mt-6 px-5">
        <div class="mb-2 flex items-center justify-between px-0.5">
            <h3 class="section-label">Progres siklus gajian</h3>
            <div class="flex items-center gap-1 font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                <x-icon name="calendar" :size="10" />
                Hari ini: {{ $progress['today_label'] }}
            </div>
        </div>

        <div class="panel p-5">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="{{ $progress['status']['text'] }}">
                        <x-icon :name="$progress['status']['icon']" :size="14" :stroke-width="2.5" />
                    </span>
                    <span class="text-[10px] font-medium uppercase tracking-[0.06em] {{ $progress['status']['text'] }}">
                        {{ $progress['status']['msg'] }}
                    </span>
                </div>
                <div class="flex shrink-0 flex-col items-end">
                    <span class="font-serif text-2xl font-semibold leading-none text-ink tabular-nums">{{ $progress['days_left'] }}</span>
                    <span class="font-mono text-[8px] uppercase tracking-[0.12em] text-muted">Hari tersisa</span>
                </div>
            </div>

            <div class="relative h-2 w-full overflow-hidden rounded-full border border-line bg-surface-alt">
                <div class="h-full rounded-full transition-all duration-1000 ease-out {{ $progress['status']['color'] }}" style="width: {{ $progress['progress'] }}%"></div>
            </div>

            <div class="mt-3 flex justify-between px-0.5">
                <div class="flex flex-col">
                    <span class="font-mono text-[7px] uppercase tracking-[0.12em] text-muted">Awal siklus</span>
                    <span class="font-mono text-[9px] text-ink-soft">{{ $progress['start_label'] }}</span>
                </div>
                <div class="flex flex-col items-end">
                    <span class="font-mono text-[7px] uppercase tracking-[0.12em] text-muted">Target gajian</span>
                    <span class="font-mono text-[9px] text-ink-soft">{{ $progress['end_label'] }}</span>
                </div>
            </div>
        </div>
    </div>

    @if (count($pendingRecurring) > 0)
        <div class="mt-6 px-5">
            <div class="mb-2 flex items-center justify-between px-0.5">
                <h3 class="section-label">Tagihan rutin jatuh tempo</h3>
                <span class="badge">{{ count($pendingRecurring) }} tagihan</span>
            </div>

            <div class="space-y-2">
                @foreach ($pendingRecurring as $recurring)
                    <div class="panel flex flex-col gap-3 p-3.5">
                        <div class="flex items-center gap-3">
                            <div class="icon-box shrink-0">{{ $recurring['category']['icon'] ?? '🔔' }}</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-ink">{{ $recurring['note'] }}</p>
                                <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                                    {{ $recurring['category']['name'] ?? 'Tanpa kategori' }} · {{ Currency::rupiah($recurring['amount']) }}
                                </p>
                            </div>
                            <span class="badge shrink-0 border-0 bg-neg/10 text-neg">Jatuh tempo</span>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('recurring.pay', $recurring['id']) }}"
                            class="border-t border-line pt-3"
                            data-confirm
                            data-confirm-title="Catat tagihan ini?"
                            data-confirm-message="{{ $recurring['note'] }} sebesar {{ Currency::rupiah($recurring['amount']) }} akan dicatat sebagai pengeluaran hari ini."
                            data-confirm-label="Ya, catat"
                            data-confirm-tone="primary"
                        >
                            @csrf
                            <button type="submit" class="btn btn-primary min-h-9 w-full gap-1.5 px-3 text-xs">
                                <x-icon name="check-circle-2" :size="13" />
                                Tandai sudah bayar
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (count($dashboard['critical_budgets']) > 0)
        <div class="mt-6 px-5">
            <div class="mb-2 flex items-center justify-between px-0.5">
                <h3 class="section-label">Penasihat keuangan</h3>
            </div>

            <div
                id="ai-coach-card"
                class="panel p-5"
                data-ai-coach-url="{{ route('ai-coach') }}"
                data-ai-coach-loaded="{{ $aiAdvice ? 'true' : 'false' }}"
            >
                <div class="mb-3 flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 bg-accent px-2 py-1 font-mono text-[9px] uppercase tracking-[0.1em] text-accent-ink">
                        <x-icon name="bot" :size="11" :stroke-width="2.5" />
                        AI Coach Duitku
                    </span>
                    <span id="ai-coach-loading" class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted {{ $aiAdvice ? 'hidden' : '' }}">
                        Menyusun saran...
                    </span>
                </div>
                <p id="ai-coach-advice" class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">
                    @if ($aiAdvice)
                        {!! nl2br(preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($aiAdvice))) !!}
                    @else
                        Saran sedang disiapkan, mohon tunggu sebentar.
                    @endif
                </p>
            </div>
        </div>
    @endif

    <div class="mt-9 px-5">
        <div class="mb-4 flex items-center justify-between px-0.5">
            <h3 class="section-label">Monitoring budget</h3>
        </div>

        @if (count($categories) > 0)
            <div class="grid grid-cols-2 gap-3">
                @foreach ($categories as $category)
                    @php
                        $hasBudget = $category['has_budget'];
                        $isOverBudget = $category['is_over_budget'];
                        $color = $category['color'] ?: '#6a6152';
                        $barColor = $isOverBudget ? '#b34a32' : ($category['raw_percentage'] > 80 ? '#b07a2a' : $color);
                    @endphp
                    <a
                        href="{{ route('laporan', ['category' => $category['id']]) }}"
                        class="panel flex h-full flex-col justify-between p-4 transition-colors hover:border-line-strong active:scale-[0.99]"
                    >
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <div class="icon-box" style="background-color: {{ $color }}15; color: {{ $color }};">
                                {{ $category['icon'] ?? '🏷️' }}
                            </div>

                            @if ($hasBudget)
                                <span class="badge border-0 px-2 py-1 text-[9px] {{ $isOverBudget ? 'bg-neg/10 text-neg' : 'bg-surface-alt text-ink-soft' }}">
                                    {{ $isOverBudget ? 'Melebihi' : round($category['percentage']).'%' }}
                                </span>
                            @else
                                <span class="font-mono text-[8px] uppercase tracking-[0.1em] text-muted">Tanpa batas</span>
                            @endif
                        </div>

                        <div>
                            <h4 class="mb-1 truncate text-[11px] font-semibold uppercase tracking-tight text-ink">{{ $category['name'] }}</h4>

                            <div class="mb-3 flex flex-col">
                                <span class="font-mono text-xs font-medium tabular-nums {{ $isOverBudget ? 'text-neg' : 'text-ink' }}">
                                    {{ Currency::rupiah($category['used']) }}
                                </span>
                                <span class="font-mono text-[8px] uppercase tracking-[0.08em] text-muted">
                                    {{ $hasBudget ? 'Batas: '.Currency::rupiah($category['budget']) : 'Total terpakai' }}
                                </span>
                            </div>

                            @if ($hasBudget)
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-alt">
                                    <div class="h-full rounded-full transition-all duration-1000" style="width: {{ $category['percentage'] }}%; background-color: {{ $barColor }};"></div>
                                </div>
                            @else
                                <div class="h-1.5 w-full"></div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="border border-dashed border-line-strong bg-surface/60 p-10 text-center">
                <div class="mb-2 font-serif text-2xl text-muted">—</div>
                <p class="font-mono text-[10px] uppercase leading-relaxed tracking-[0.08em] text-muted">
                    Belum ada pengeluaran.<br>Saldo aman.
                </p>
            </div>
        @endif
    </div>
</div>

@include('partials.recurring-modal', ['pendingRecurring' => $pendingRecurring])
@endsection
