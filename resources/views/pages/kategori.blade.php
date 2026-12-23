@extends('layouts.app')

@section('title', 'Duitku — Kategori')

@section('content')
@php
    $categories = [
        ['name' => 'Makan & Minuman', 'icon' => '🍔', 'color' => '#3B82F6', 'type' => 'pengeluaran', 'budget' => 1500000],
        ['name' => 'Transportasi', 'icon' => '🚌', 'color' => '#10B981', 'type' => 'pengeluaran', 'budget' => 600000],
        ['name' => 'Hiburan', 'icon' => '🎬', 'color' => '#F59E0B', 'type' => 'pengeluaran', 'budget' => 500000],
        ['name' => 'Gaji', 'icon' => '💼', 'color' => '#3F6B4A', 'type' => 'pemasukan', 'budget' => 0],
    ];
    $recurring = [
        ['name' => 'Internet', 'icon' => '🌐', 'billing_date' => 10, 'amount' => 300000, 'active' => true],
        ['name' => 'Listrik', 'icon' => '💡', 'billing_date' => 20, 'amount' => 250000, 'active' => true],
    ];
@endphp

<x-page-header title="Atur" subtitle="Kategori & tagihan rutin" />

<div class="mt-5 px-5">
    <div class="mb-3 flex items-center justify-between">
        <h3 class="section-label">Kategori</h3>
        <button type="button" class="btn btn-quiet min-h-8 gap-1 px-2 font-mono text-[10px] uppercase tracking-[0.08em]">
            <x-icon name="plus" :size="12" :stroke-width="2.5" />
            Tambah
        </button>
    </div>

    <div class="space-y-2">
        @foreach ($categories as $category)
            <div class="panel flex items-center gap-3 p-3.5">
                <div class="icon-box shrink-0" style="background-color: {{ $category['color'] }}15; color: {{ $category['color'] }};">
                    {{ $category['icon'] }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">{{ $category['name'] }}</p>
                    <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                        {{ $category['type'] }}
                        @if ($category['budget'] > 0)
                            · Batas Rp {{ number_format($category['budget'], 0, ',', '.') }}
                        @endif
                    </p>
                </div>
                <button type="button" class="btn-icon" title="Ubah">
                    <x-icon name="pencil" :size="15" />
                </button>
            </div>
        @endforeach
    </div>
</div>

<div class="mt-7 px-5">
    <div class="mb-3 flex items-center justify-between">
        <h3 class="section-label">Tagihan rutin</h3>
        <span class="badge">
            <x-icon name="repeat" :size="11" />
            2 aktif
        </span>
    </div>

    <div class="space-y-2">
        @foreach ($recurring as $rec)
            <div class="panel flex items-center gap-3 p-3.5">
                <div class="icon-box shrink-0">{{ $rec['icon'] }}</div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">{{ $rec['name'] }}</p>
                    <p class="font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                        Tanggal {{ $rec['billing_date'] }} · Rp {{ number_format($rec['amount'], 0, ',', '.') }}
                    </p>
                </div>
                <button type="button" class="btn-icon" title="Hapus">
                    <x-icon name="trash-2" :size="15" />
                </button>
            </div>
        @endforeach
    </div>
</div>
@endsection
