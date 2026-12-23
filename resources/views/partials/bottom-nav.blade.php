@php
        $current = match (true) {
        request()->routeIs('laporan') => 'laporan',
        request()->routeIs('kategori') => 'kategori',
        request()->routeIs('statistik') => 'statistik',
        default => 'dashboard',
    };
    $menus = [
        ['id' => 'dashboard', 'icon' => 'home', 'label' => 'Beranda', 'route' => 'dashboard'],
        ['id' => 'laporan', 'icon' => 'file-text', 'label' => 'Laporan', 'route' => 'laporan'],
        ['id' => 'input', 'icon' => 'plus', 'label' => 'Catat', 'route' => null],
        ['id' => 'kategori', 'icon' => 'layout-grid', 'label' => 'Atur', 'route' => 'kategori'],
        ['id' => 'statistik', 'icon' => 'trending-up', 'label' => 'Statistik', 'route' => 'statistik'],
    ];
@endphp

<nav class="dock" aria-label="Navigasi utama">
    <div class="dock-inner">
        @foreach ($menus as $menu)
            @if ($menu['id'] === 'input')
                <button type="button" class="dock-primary" onclick="openActionHub()" aria-label="{{ $menu['label'] }}">
                    <span class="dock-primary-box">
                        <x-icon :name="$menu['icon']" :size="22" :stroke-width="2.5" />
                    </span>
                    <span class="dock-label">{{ $menu['label'] }}</span>
                </button>
            @else
                @php $active = $current === $menu['id']; @endphp
                <a href="{{ route($menu['route']) }}" class="dock-item {{ $active ? 'is-active' : '' }}"
                    @if ($active) aria-current="page" @endif>
                    <x-icon :name="$menu['icon']" :size="20" />
                    <span class="dock-label">{{ $menu['label'] }}</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
