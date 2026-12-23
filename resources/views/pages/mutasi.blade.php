@extends('layouts.app')

@section('title', 'Duitku — Mutasi')

@section('content')
@php
@endphp

<div class="border-b border-line px-5 pb-6 pt-8">
    <a href="{{ route('dashboard') }}" class="btn btn-quiet -ml-2 min-h-8 gap-1.5 px-2 font-mono text-[10px] uppercase tracking-[0.08em]">
        <x-icon name="arrow-left" :size="13" />
        Kembali
    </a>
    <div class="mt-4 flex items-baseline gap-2">
        <span class="font-serif text-[21px] font-semibold tracking-tight text-ink">Duitku</span>
        <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">arus kas</span>
    </div>
    <h1 class="mt-4 font-serif text-2xl font-semibold text-ink">Mutasi antar kantong</h1>
</div>

<div class="mt-5 px-5">
    <form class="space-y-4" onsubmit="return false;">
        <div class="panel flex items-center justify-between gap-4 p-4">
            <div class="text-center">
                <p class="section-label">Dari</p>
                <p class="mt-1 font-mono text-sm font-medium text-ink">Cash</p>
            </div>
            <div class="icon-box text-mut">
                <x-icon name="arrow-left-right" :size="18" />
            </div>
            <div class="text-center">
                <p class="section-label">Ke</p>
                <p class="mt-1 font-mono text-sm font-medium text-ink">Bank</p>
            </div>
        </div>

        <div>
            <label class="field-label">Nominal</label>
            <input type="text" class="field font-mono text-lg" value="Rp 500.000" inputmode="numeric">
        </div>

        <div>
            <label class="field-label">Kategori</label>
            <select class="field">
                <option>Mutasi saldo</option>
            </select>
        </div>

        <div>
            <label class="field-label">Catatan</label>
            <input type="text" class="field" placeholder="Contoh: Pindah ke rekening bank">
        </div>

        <div>
            <label class="field-label">Tanggal</label>
            <input type="date" class="field font-mono text-xs" value="{{ now()->toDateString() }}">
        </div>

        <button type="submit" class="btn btn-primary w-full">
            Simpan mutasi
        </button>
    </form>
</div>
@endsection
