@extends('layouts.app')

@section('title', 'Duitku — Laporan')

@use('App\Support\Currency')

@section('content')
@php
    $hasAdvancedFilter = ! empty($filters['type'])
        || ! empty($filters['category'])
        || ! empty($filters['method'])
        || $filters['start'] !== $range['start']
        || $filters['end'] !== $range['end'];
    $netto = $summary['income'] - $summary['expense'];
    $filterQuery = array_filter([
        'start' => $filters['start'],
        'end' => $filters['end'],
        'type' => $filters['type'],
        'category' => $filters['category'],
        'method' => $filters['method'],
        'q' => $filters['q'],
        'page' => request('page'),
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<header class="sticky top-0 z-30 border-b border-line bg-paper px-5 pb-4 pt-8">
    <div class="mb-4 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('dashboard') }}" class="btn btn-icon shrink-0" aria-label="Kembali">
                <x-icon name="arrow-left" :size="18" :stroke-width="2.5" />
            </a>
            <div class="min-w-0">
                <h1 class="truncate font-serif text-xl font-semibold tracking-tight text-ink">Riwayat</h1>
                <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">Laporan transaksi</p>
            </div>
        </div>

        <span class="badge shrink-0">
            <x-icon name="calendar" :size="11" />
            {{ $rangeLabel }}
        </span>
    </div>

    <form method="GET" action="{{ route('laporan') }}" class="space-y-2.5">
        <div class="flex gap-2">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="15" />
                </span>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari catatan..."
                    class="field pl-10"
                >
            </div>
            <button type="submit" class="btn shrink-0 px-4 text-xs">Cari</button>
        </div>

        <details class="group" @if ($hasAdvancedFilter) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between border border-line bg-surface px-3 py-2 font-mono text-[10px] uppercase tracking-[0.08em] text-muted">
                <span class="flex items-center gap-2">
                    <x-icon name="sliders-horizontal" :size="14" />
                    Filter lanjutan
                </span>
                <span class="flex items-center gap-1">
                    @if ($hasAdvancedFilter)
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                    @endif
                    <x-icon name="chevron-right" :size="12" class="transition-transform group-open:rotate-90" />
                </span>
            </summary>

            <div class="space-y-4 border border-t-0 border-line bg-surface p-4">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="field-label" for="filter-start">Mulai</label>
                        <input id="filter-start" type="date" name="start" value="{{ $filters['start'] }}" class="field text-[10px]">
                    </div>
                    <div>
                        <label class="field-label" for="filter-end">Sampai</label>
                        <input id="filter-end" type="date" name="end" value="{{ $filters['end'] }}" class="field text-[10px]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="field-label" for="filter-category">Kategori</label>
                        <select id="filter-category" name="category" class="field text-[10px]">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="filter-method">Metode</label>
                        <select id="filter-method" name="method" class="field text-[10px]">
                            <option value="">Semua metode</option>
                            <option value="cash" @selected($filters['method'] === 'cash')>Cash</option>
                            <option value="transfer" @selected($filters['method'] === 'transfer')>Transfer</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="field-label" for="filter-type">Tipe</label>
                    <select id="filter-type" name="type" class="field text-[10px]">
                        <option value="">Semua tipe</option>
                        <option value="pemasukan" @selected($filters['type'] === 'pemasukan')>Pemasukan</option>
                        <option value="pengeluaran" @selected($filters['type'] === 'pengeluaran')>Pengeluaran</option>
                        <option value="mutasi" @selected($filters['type'] === 'mutasi')>Mutasi</option>
                    </select>
                </div>

                @if (isset($errors) && $errors->any())
                    <p class="border border-danger/40 bg-danger/10 px-3 py-2 text-xs text-danger">
                        {{ $errors->first() }}
                    </p>
                @endif

                <div class="grid grid-cols-2 gap-2.5">
                    <button type="submit" class="btn btn-primary text-xs">Terapkan</button>
                    <a href="{{ route('laporan') }}" class="btn gap-1.5 text-xs">
                        <x-icon name="repeat" :size="12" />
                        Reset
                    </a>
                </div>
            </div>
        </details>
    </form>
</header>

<div class="mt-5 px-5">
    <div class="panel p-6 text-center">
        <p class="section-label">Netto periode ini</p>
        <h2 class="mb-6 mt-1.5 font-serif text-3xl font-semibold tracking-tight text-ink tabular-nums">
            {{ Currency::rupiah($netto) }}
        </h2>

        <div class="grid grid-cols-3 gap-2 border-t border-line pt-5">
            <div>
                <p class="mb-1 font-mono text-[8px] uppercase tracking-[0.1em] text-muted">Masuk</p>
                <p class="font-mono text-[11px] font-medium text-pos tabular-nums">
                    + {{ Currency::rupiah($summary['income']) }}
                </p>
            </div>
            <div class="border-x border-line">
                <p class="mb-1 font-mono text-[8px] uppercase tracking-[0.1em] text-muted">Keluar</p>
                <p class="font-mono text-[11px] font-medium text-neg tabular-nums">
                    - {{ Currency::rupiah($summary['expense']) }}
                </p>
            </div>
            <div>
                <p class="mb-1 font-mono text-[8px] uppercase tracking-[0.1em] text-muted">Mutasi</p>
                <p class="font-mono text-[11px] font-medium text-mut tabular-nums">
                    {{ Currency::rupiah($summary['mutation']) }}
                </p>
            </div>
        </div>
    </div>
</div>

<div class="mt-4 mb-6 px-5">
    <div class="mb-3 flex items-center justify-between">
        <h3 class="section-label">Daftar transaksi</h3>
        <span class="badge">{{ $transactions->total() }} data</span>
    </div>

    @if ($transactions->isEmpty())
        <div class="flex flex-col items-center justify-center gap-3 border border-dashed border-line-strong bg-surface/60 py-16 text-center">
            <x-icon name="search" :size="28" class="text-muted opacity-40" />
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted">Belum ada data.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($transactions as $trx)
                @php
                    $isMutation = $trx->type === 'mutasi';
                    $isIncome = $trx->type === 'pemasukan';
                    $isMutationIn = $isMutation && str_contains((string) $trx->note, '[MASUK]');
                    $color = $trx->category?->color ?: '#6a6152';
                    $sign = ($isIncome || $isMutationIn) ? '+' : '-';
                    $title = $isMutation ? 'Mutasi saldo' : ($trx->category?->name ?? 'Tanpa kategori');
                    $note = trim((string) ($trx->note ?? ''));
                @endphp

                <div class="panel flex flex-col gap-3.5 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 gap-3">
                            @if ($isMutation)
                                <div class="icon-box shrink-0" style="background-color: #4f46e515; color: #4f46e5;">
                                    <x-icon name="arrow-left-right" :size="18" />
                                </div>
                            @else
                                <div class="icon-box shrink-0" style="background-color: {{ $color }}15; color: {{ $color }};">
                                    {{ $trx->category?->icon ?? '🏷️' }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <h4 class="truncate text-sm font-semibold uppercase leading-tight text-ink">{{ $title }}</h4>
                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <x-icon name="calendar" :size="10" class="text-muted" />
                                    <p class="font-mono text-[9px] uppercase tracking-[0.04em] text-muted">
                                        {{ $trx->date?->locale('id')->translatedFormat('j M Y') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="font-mono text-base font-medium tabular-nums {{ $isMutation ? 'text-mut' : ($isIncome ? 'text-pos' : 'text-neg') }}">
                                {{ $sign }} {{ Currency::rupiah($trx->amount) }}
                            </p>
                            <span class="mt-0.5 inline-block border border-line bg-surface-alt px-1.5 py-0.5 font-mono text-[8px] uppercase tracking-[0.06em] {{ $isMutation ? 'text-mut' : 'text-muted' }}">
                                {{ $trx->payment_method }}
                            </span>
                        </div>
                    </div>

                    @if ($note !== '')
                        <div class="rounded-xs border-l-2 px-3 py-2.5 {{ $isMutation ? 'border-mut' : 'border-accent' }} bg-surface-alt/60">
                            <p class="text-left text-[11px] font-medium leading-relaxed text-ink-soft">
                                "{{ $note }}"
                            </p>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2 border-t border-line pt-3">
                        <a
                            href="{{ $isMutation ? route('mutasi.edit', $trx->id) : route('transaksi.edit', $trx->id) }}"
                            class="flex items-center justify-center gap-2 border border-line py-2.5 font-mono text-[9px] uppercase tracking-[0.08em] text-muted transition-colors hover:bg-surface-alt hover:text-ink active:scale-[0.99]"
                        >
                            <x-icon name="pencil" :size="12" :stroke-width="2.5" />
                            Ubah
                        </a>
                        <form
                            method="POST"
                            action="{{ route('transaksi.destroy', array_merge(['transaction' => $trx->id], $filterQuery)) }}"
                            data-confirm
                            data-confirm-title="{{ $isMutation ? 'Hapus kedua sisi transaksi mutasi ini?' : 'Hapus transaksi ini?' }}"
                            data-confirm-message="Catatan ini akan dihapus dari riwayat dan tidak dapat dibatalkan."
                            data-confirm-label="Hapus"
                            data-confirm-tone="danger"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="flex h-full w-full items-center justify-center gap-2 border border-line py-2.5 font-mono text-[9px] uppercase tracking-[0.08em] text-danger transition-colors hover:bg-surface-alt active:scale-[0.99]"
                            >
                                <x-icon name="trash-2" :size="12" :stroke-width="2.5" />
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($transactions->hasPages())
            <div class="mt-5 flex items-center justify-between gap-3">
                @if ($transactions->onFirstPage())
                    <span class="btn pointer-events-none min-h-9 px-3 text-xs opacity-40">Sebelumnya</span>
                @else
                    <a href="{{ $transactions->previousPageUrl() }}" class="btn min-h-9 px-3 text-xs">Sebelumnya</a>
                @endif

                <span class="font-mono text-[10px] uppercase tracking-[0.08em] text-muted">
                    Hal {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}
                </span>

                @if ($transactions->hasMorePages())
                    <a href="{{ $transactions->nextPageUrl() }}" class="btn min-h-9 px-3 text-xs">Berikutnya</a>
                @else
                    <span class="btn pointer-events-none min-h-9 px-3 text-xs opacity-40">Berikutnya</span>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
