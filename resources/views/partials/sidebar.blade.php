@php
    $user = auth()->user();

    $menu = [
        ['group' => 'Dashbor'],
        ['label' => 'Dasbor', 'route' => 'dasbor', 'icon' => 'grid', 'permission' => 'dashboard.view'],

        ['group' => 'Inventaris'],
        ['label' => 'Kategori', 'route' => 'kategori', 'icon' => 'tag', 'permission' => 'kategori.view'],
        ['label' => 'Barang', 'route' => 'barang', 'icon' => 'box', 'permission' => 'barang.view'],
        ['label' => 'Barang Masuk', 'route' => 'barang-masuk', 'icon' => 'arrow-down-circle', 'permission' => 'barang_masuk.view_own', 'permission_any' => ['barang_masuk.view_own', 'barang_masuk.view']],
        ['label' => 'Barang Keluar', 'route' => 'barang-keluar', 'icon' => 'arrow-up-circle', 'permission' => 'barang_keluar.view_own', 'permission_any' => ['barang_keluar.view_own', 'barang_keluar.view']],
        ['label' => 'Stok Opname', 'route' => 'stok-opname', 'icon' => 'clipboard-check', 'permission' => 'stok_opname.view'],
        ['label' => 'Ruangan', 'route' => 'ruangan', 'icon' => 'map-pin', 'permission' => 'ruangan.view_own', 'permission_any' => ['ruangan.view_own', 'ruangan.manage']],
        ['label' => 'Pindah Barang', 'route' => 'pindah-barang', 'icon' => 'repeat', 'permission' => 'pindah_barang.view_own', 'permission_any' => ['pindah_barang.view_own', 'pindah_barang.view']],

        ['group' => 'Laporan'],
        ['label' => 'Log Tambah', 'route' => 'log-tambah', 'icon' => 'file-plus', 'permission' => 'log_tambah.view'],
        ['label' => 'Log Edit', 'route' => 'log-edit', 'icon' => 'edit-3', 'permission' => 'log_edit.view'],
        ['label' => 'Log Hapus', 'route' => 'log-hapus', 'icon' => 'trash-2', 'permission' => 'log_hapus.view'],

        ['group' => 'ADMIN'],
        ['label' => 'Akun', 'route' => 'admin.akun.index', 'icon' => 'users', 'permission' => 'akun.manage'],
        ['label' => 'Log Modifikasi Akun', 'route' => 'akun.edit', 'icon' => 'activity', 'permission' => 'akun_log_modifikasi.view', 'permission_any' => ['akun.manage', 'akun_log_modifikasi.view']],
        ['label' => 'Log Reset Akun', 'route' => 'admin.akun.log-reset', 'icon' => 'refresh-cw', 'permission' => 'akun.manage'],
        ['label' => 'Log Hapus Akun', 'route' => 'admin.akun.log-hapus', 'icon' => 'user-x', 'permission' => 'akun.manage'],
    ];
@endphp

<aside id="sidebar" class="sidebar">
    <div class="sidebar__logo" aria-label="{{ $systemName }}">
        <div class="sidebar__logo-mark">
            <img src="{{ $websiteLogoUrl }}" alt="Logo Website" class="sidebar__logo-img">
        </div>

        <button type="button" id="sidebar-close" class="sidebar__close lg:hidden" aria-label="Tutup Menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6" aria-hidden="true">
                <path d="M18 6L6 18M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <nav class="sidebar__nav" aria-label="Navigasi utama">
        @php $groupShown = false; @endphp
        @foreach ($menu as $item)
            @if (isset($item['group']))
                @php
                    $groupShown = collect($menu)
                        ->filter(fn ($menuItem) => ! isset($menuItem['group']))
                        ->contains(function ($menuItem) use ($item, $user) {
                            $hasPermission = collect($menuItem['permission_any'] ?? [$menuItem['permission']])->contains(
                                fn ($permission) => $user?->hasPermission($permission)
                            );

                            return match ($item['group']) {
                                'Dashbor' => $menuItem['permission'] === 'dashboard.view' && $hasPermission,
                                'Inventaris' => in_array($menuItem['permission'], ['kategori.view', 'barang.view', 'barang_masuk.view_own', 'barang_keluar.view_own', 'stok_opname.view', 'ruangan.view_own', 'pindah_barang.view_own'], true) && $hasPermission,
                                'Laporan' => in_array($menuItem['permission'], ['log_tambah.view', 'log_edit.view', 'log_hapus.view'], true) && $hasPermission,
                                'ADMIN' => in_array($menuItem['permission'], ['akun.manage', 'akun_log_modifikasi.view'], true) && $hasPermission,
                                default => false,
                            };
                        });
                @endphp

                @if ($groupShown)
                    <p class="sidebar__group-label">{{ $item['group'] }}</p>
                @endif
            @elseif (collect($item['permission_any'] ?? [$item['permission']])->contains(fn ($permission) => $user?->hasPermission($permission)))
                @php
                    if ($item['route'] === 'kategori') {
                        $active = request()->routeIs('kategori', 'kategori.tambah', 'kategori.edit');
                    } elseif ($item['route'] === 'barang') {
                        $active = request()->routeIs('barang', 'barang.tambah', 'barang.edit');
                    } elseif ($item['route'] === 'barang-masuk') {
                        $active = request()->routeIs('barang-masuk', 'barang-masuk.tambah', 'barang-masuk.edit');
                    } elseif ($item['route'] === 'barang-keluar') {
                        $active = request()->routeIs('barang-keluar', 'barang-keluar.tambah', 'barang-keluar.edit');
                    } elseif ($item['route'] === 'stok-opname') {
                        $active = request()->routeIs('stok-opname', 'stok-opname.tambah', 'stok-opname.edit');
                    } elseif ($item['route'] === 'ruangan') {
                        $active = request()->routeIs('ruangan', 'ruangan.tambah');
                    } elseif ($item['route'] === 'pindah-barang') {
                        $active = request()->routeIs('pindah-barang', 'pindah-barang.tambah');
                    } elseif ($item['route'] === 'admin.akun.index') {
                        $active = request()->routeIs('admin.akun.index', 'admin.akun.detail');
                    } else {
                        $active = request()->routeIs($item['route']);
                    }
                @endphp
                <a href="{{ route($item['route']) }}" class="sidebar__link {{ $active ? 'sidebar__link--active' : '' }}">
                    <span class="sidebar__icon">
                        @include('partials.icons.' . $item['icon'])
                    </span>
                    <span class="sidebar__label">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
