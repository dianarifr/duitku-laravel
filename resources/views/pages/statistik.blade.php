@extends('layouts.app')

@section('title', 'Duitku — Statistik')

@use('App\Support\Currency')

@section('content')
@php
    $items = $stats['items'];
    $total = $stats['total'];
    $topCategory = $stats['top_category'];
    $type = $stats['type'];
    $typeLabel = $type === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
@endphp

<div class="min-h-screen bg-paper pb-28 font-sans">
    <header class="sticky top-0 z-20 border-b border-line bg-paper px-5 pb-4 pt-8">
        <div class="mb-4 flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="btn btn-icon shrink-0" aria-label="Kembali">
                <x-icon name="arrow-left" :size="18" :stroke-width="2.5" />
            </a>
            <h1 class="flex-1 truncate font-serif text-xl font-semibold tracking-tight text-ink">Analisis keuangan</h1>
            <span class="badge shrink-0">
                <x-icon name="calendar" :size="11" />
                {{ $stats['period']['label'] }}
            </span>
        </div>

        <div class="flex border border-line bg-surface p-1">
            <a
                href="{{ route('statistik') }}"
                class="flex-1 py-2.5 text-center font-mono text-[10px] uppercase tracking-[0.08em] transition-colors {{ $type === 'pengeluaran' ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
            >
                Pengeluaran
            </a>
            <a
                href="{{ route('statistik', ['type' => 'pemasukan']) }}"
                class="flex-1 py-2.5 text-center font-mono text-[10px] uppercase tracking-[0.08em] transition-colors {{ $type === 'pemasukan' ? 'bg-ink text-paper' : 'text-muted hover:text-ink' }}"
            >
                Pemasukan
            </a>
        </div>
    </header>

    <div class="mt-5 px-5">
        <div class="panel flex flex-col items-center overflow-hidden p-6">
            <h3 class="section-label mb-2">Proporsi {{ $typeLabel }}</h3>

            @if (count($items) > 0)
                <div class="relative h-[320px] w-full">
                    <div class="pointer-events-none absolute inset-0 z-10 flex flex-col items-center justify-center">
                        <span class="mb-1 font-mono text-[9px] uppercase tracking-[0.1em] text-muted">Periode ini</span>
                        <span class="font-serif text-xl font-semibold tracking-tight tabular-nums {{ $type === 'pemasukan' ? 'text-pos' : 'text-neg' }}">
                            {{ Currency::rupiah($total) }}
                        </span>
                    </div>

                    @php
                        $circumference = 2 * M_PI * 80;
                        $offset = 0;
                    @endphp

                    <svg viewBox="0 0 200 200" class="mx-auto h-full w-full" role="img" aria-label="Grafik proporsi {{ $typeLabel }} per kategori">
                        <circle cx="100" cy="100" r="80" fill="none" stroke="var(--color-surface-alt)" stroke-width="25" />
                        @foreach ($items as $item)
                            @php
                                $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $item['color']) === 1
                                    ? $item['color']
                                    : '#6A6152';
                                $segmentLength = $total > 0 ? ($item['value'] / $total) * $circumference : 0;
                                $dash = max(0, $segmentLength - (count($items) > 1 ? 2 : 0));
                            @endphp
                            <circle
                                cx="100"
                                cy="100"
                                r="80"
                                fill="none"
                                stroke="{{ $safeColor }}"
                                stroke-width="25"
                                stroke-dasharray="{{ number_format($dash, 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                                stroke-dashoffset="{{ number_format(-$offset, 3, '.', '') }}"
                                transform="rotate(-90 100 100)"
                            />
                            @php $offset += $segmentLength; @endphp
                        @endforeach
                    </svg>
                </div>
            @else
                <div class="flex h-[300px] flex-col items-center justify-center text-center">
                    <span class="mb-3 font-serif text-3xl text-muted">—</span>
                    <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted">Belum ada data transaksi.</p>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-3 px-5">
        <div class="panel flex flex-col justify-center p-5">
            <p class="section-label mb-1.5">Rata-rata / hari</p>
            <p class="font-mono text-sm font-medium uppercase tracking-tight text-ink tabular-nums">
                {{ Currency::rupiah(round($stats['daily_avg'])) }}
            </p>
        </div>

        <div class="panel flex items-center gap-3 p-4">
            @php
                $topColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($topCategory['color'] ?? '')) === 1
                    ? $topCategory['color']
                    : null;
            @endphp
            <div
                class="icon-box shrink-0"
                @if ($topCategory && $topColor)
                    style="background-color: {{ $topColor }}15; color: {{ $topColor }};"
                @endif
            >
                {{ $topCategory['icon'] ?? '—' }}
            </div>
            <div class="min-w-0">
                <p class="section-label mb-0.5">Kategori terbesar</p>
                <p class="truncate text-[11px] font-semibold uppercase tracking-tight text-ink">
                    {{ $topCategory['name'] ?? '-' }}
                </p>
            </div>
        </div>
    </div>

    @if (count($items) > 0)
        <div class="mt-9 px-5">
            <div class="mb-3 flex items-center justify-between px-0.5">
                <h3 class="section-label">Intensitas kategori</h3>
                <span class="badge">{{ count($items) }} jenis</span>
            </div>
            <div class="flex h-4 w-full overflow-hidden rounded-full border border-line bg-surface-alt">
                @foreach ($items as $item)
                    @php
                        $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $item['color']) === 1
                            ? $item['color']
                            : '#6A6152';
                    @endphp
                    <div
                        class="h-full border-r border-surface last:border-none"
                        style="width: {{ $total > 0 ? ($item['value'] / $total) * 100 : 0 }}%; background-color: {{ $safeColor }};"
                    ></div>
                @endforeach
            </div>
        </div>

        <div class="mt-9 space-y-3 px-5">
            <div class="mb-2 flex items-end justify-between px-0.5">
                <h3 class="section-label">Rincian per kategori</h3>
                <span class="font-mono text-[11px] font-medium text-ink tabular-nums">{{ Currency::rupiah($total) }}</span>
            </div>

            @foreach ($items as $item)
                @php
                    $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $item['color']) === 1
                        ? $item['color']
                        : '#6A6152';
                @endphp
                <div class="panel flex items-center justify-between gap-3 p-4 transition-colors hover:border-line-strong active:scale-[0.99]">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="icon-box shrink-0" style="background-color: {{ $safeColor }}15; color: {{ $safeColor }};">
                            {{ $item['icon'] }}
                        </div>
                        <div class="min-w-0">
                            <p class="mb-0.5 truncate text-sm font-semibold uppercase leading-none tracking-tight text-ink">{{ $item['name'] }}</p>
                            <p class="font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                                {{ number_format($item['percentage'], 1, ',', '.') }}% dari total
                            </p>
                        </div>
                    </div>
                    <p class="shrink-0 font-mono text-sm font-medium tabular-nums text-ink-soft">
                        {{ Currency::rupiah($item['value']) }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
