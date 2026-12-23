@extends('layouts.app')

@section('title', 'Duitku — Catat Transaksi')

@section('content')
@php
    $type = request('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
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
    <h1 class="mt-4 font-serif text-2xl font-semibold text-ink">
        {{ $type === 'pemasukan' ? 'Catat pemasukan' : 'Catat pengeluaran' }}
    </h1>
</div>

<div class="mt-5 px-5">
    <div class="grid grid-cols-2 gap-2">
        <a href="{{ route('transaksi.baru') }}?type=pengeluaran" class="btn min-h-10 text-xs {{ $type === 'pengeluaran' ? 'btn-primary' : '' }}">Pengeluaran</a>
        <a href="{{ route('transaksi.baru') }}?type=pemasukan" class="btn min-h-10 text-xs {{ $type === 'pemasukan' ? 'btn-primary' : '' }}">Pemasukan</a>
    </div>

    <form class="mt-5 space-y-4" onsubmit="return false;">
        <div>
            <label class="field-label">Nominal</label>
            <input type="text" class="field font-mono text-lg" value="Rp 25.000" inputmode="numeric">
        </div>

        <div>
            <label class="field-label">Kategori</label>
            <select class="field">
                <option>{{ $type === 'pemasukan' ? 'Gaji' : 'Makan & Minuman' }}</option>
                <option>{{ $type === 'pemasukan' ? 'Bonus' : 'Transportasi' }}</option>
            </select>
        </div>

        <div>
            <label class="field-label">Catatan</label>
            <input type="text" class="field" placeholder="Contoh: Makan siang">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="field-label">Tanggal</label>
                <input type="date" class="field font-mono text-xs" value="{{ now()->toDateString() }}">
            </div>
            <div>
                <label class="field-label">Metode</label>
                <select class="field">
                    <option>Cash</option>
                    <option>Transfer</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-full">
            Simpan transaksi
        </button>
    </form>
</div>
@endsection
