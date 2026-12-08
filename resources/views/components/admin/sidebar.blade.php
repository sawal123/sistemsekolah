<aside id="sidebar" class="glass-sidebar h-full flex flex-col z-[1100] absolute lg:relative overflow-y-auto"
    x-bind:class="{ 'collapsed': !$store.sidebar.open }" style="flex-shrink:0;">

    {{-- Logo --}}
    <div class="px-5 py-5 flex items-center justify-between border-b" style="border-color:rgba(99,102,241,0.12);">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                </svg>
            </div>
            <div style="white-space:nowrap;">
                <p class="txt-primary font-bold text-sm leading-tight">SMA Nusantara</p>
                <p class="txt-muted" style="font-size:11px;">{{ auth()->user()->hasRole('admin') ? 'Admin Panel' : 'Panel Guru' }}</p>
            </div>
        </div>
        <button @click="$store.sidebar.toggle()"
            class="lg:hidden flex items-center justify-center hover:bg-red-500/20 transition-all z-50 cursor-pointer"
            style="width:32px;height:32px;border-radius:8px;border:none;background:rgba(239,68,68,0.1);color:#ef4444;">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Menu --}}
    <nav id="sidebar-menu" class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto" style="min-width:242px;">

        @hasrole('admin|guru')
        {{-- Dashboard --}}
        <a href="{{ route('dashboard') }}" wire:navigate
            class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" stroke-width="2" />
                    <rect x="14" y="3" width="7" height="7" rx="1.5" stroke-width="2" />
                    <rect x="3" y="14" width="7" height="7" rx="1.5" stroke-width="2" />
                    <rect x="14" y="14" width="7" height="7" rx="1.5" stroke-width="2" />
                </svg></span>
            Dashboard
        </a>
        <a href="{{ route('assistant.help') }}" wire:navigate
            class="nav-item {{ request()->routeIs('assistant.help') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.8 9.8 0 01-4.255-.96L3 20l1.12-3.36A7.56 7.56 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8Z" />
                </svg></span>
            Bantuan AI
        </a>
        @endhasrole

        @if(auth()->user()?->isAnyAdmin())
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            PPDB</p>
        <a href="{{ route('admin.ppdb.pendaftaran-murid-baru') }}" wire:navigate
            class="nav-item {{ request()->routeIs('admin.ppdb.pendaftaran-murid-baru*') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.5L19 8.5V19a2 2 0 01-2 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M13 3v6h6" />
                </svg></span>
            Pendaftaran Murid Baru
        </a>
        @endif

        @if(auth()->user()?->isAnyAdmin())
        {{-- ── Data Master ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Data Master</p>

        <div x-data="{ 
            open: false, 
            check() { this.open = this.$el.querySelector('.active') !== null; } 
        }" x-init="check()" x-on:livewire:navigated.window="setTimeout(() => check(), 50)">
            <button @click="open = !open"
                class="nav-item w-full" :class="{ 'active': open }"
                style="justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                        </svg></span>
                    Data Master
                </div>
                <svg class="chevron w-3.5 h-3.5 txt-muted flex-shrink-0" :class="{ 'open': open }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div class="submenu" :class="{ 'open': open }">
                @if(auth()->user()?->isSuperAdmin())
                <a href="{{ route('admin.data-master.unit-sekolah') }}" wire:navigate
                    class="sub-item {{ request()->routeIs('admin.data-master.unit-sekolah*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Unit
                    Sekolah (Jenjang)</a>
                @endif
                <a href="{{ route('admin.data-master.tahun-ajaran') }}" wire:navigate
                    class="sub-item {{ request()->routeIs('admin.data-master.tahun-ajaran*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Tahun
                    Ajaran & Semester</a>
                <a href="{{ route('admin.data-master.mata-pelajaran') }}" wire:navigate
                    class="sub-item {{ request()->routeIs('admin.data-master.mata-pelajaran*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Mata
                    Pelajaran</a>
                <a href="{{ route('admin.data-master.data-kelas') }}" wire:navigate
                    class="sub-item {{ request()->routeIs('admin.data-master.data-kelas*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Data
                    Kelas</a>
                <a href="{{ route('admin.data-master.jurusan') }}" wire:navigate
                    class="sub-item {{ request()->routeIs('admin.data-master.jurusan*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Jurusan / Peminatan</a>
            </div>
        </div>
        @endif

        @if(auth()->user()?->isAnyAdmin())
        {{-- ── Civitas Akademik ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Civitas Akademik</p>

        <div x-data="{ 
            open: false, 
            check() { this.open = this.$el.querySelector('.active') !== null; } 
        }" x-init="check()" x-on:livewire:navigated.window="setTimeout(() => check(), 50)">
            <button @click="open = !open" class="nav-item w-full" :class="{ 'active': open }" style="justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg></span>
                    Civitas Akademik
                </div>
                <svg class="chevron w-3.5 h-3.5 txt-muted flex-shrink-0" :class="{ 'open': open }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div class="submenu" :class="{ 'open': open }">
                <a href="{{ route('admin.civitas.data-siswa') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.civitas.data-siswa*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Data
                    Siswa</a>
                <a href="{{ route('admin.civitas.data-guru') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.civitas.data-guru*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Data
                    Guru</a>
                <a href="{{ route('admin.civitas.data-pengguna') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.civitas.data-pengguna*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Data
                    Pengguna</a>
            </div>
        </div>
        @endif

        @if(auth()->user()?->isAnyAdmin() || auth()->user()?->hasRole('guru'))
        {{-- ── KBM & Laporan ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            KBM & Laporan</p>

        <div x-data="{ 
            open: false, 
            check() { this.open = this.$el.querySelector('.active') !== null; } 
        }" x-init="check()" x-on:livewire:navigated.window="setTimeout(() => check(), 50)">
            <button @click="open = !open" class="nav-item w-full" :class="{ 'active': open }" style="justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg></span>
                    KBM & Laporan
                </div>
                <svg class="chevron w-3.5 h-3.5 txt-muted flex-shrink-0" :class="{ 'open': open }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div class="submenu" :class="{ 'open': open }">
                <a href="{{ route('admin.kbm.jadwal-pelajaran') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.kbm.jadwal-pelajaran*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Jadwal
                    Pelajaran</a>
                <a href="{{ route('admin.kbm.rekap-absensi') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.kbm.rekap-absensi*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Rekap
                    Absensi</a>
                <a href="{{ route('admin.kbm.manajemen-nilai') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.kbm.manajemen-nilai*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Manajemen
                    Nilai</a>
                <a href="{{ route('admin.kbm.e-rapor') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.kbm.e-rapor*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>e-Rapor</a>
                <a href="{{ route('admin.kbm.kalender-akademik') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.kbm.kalender-akademik*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Kalender Akademik</a>
            </div>
        </div>
        @endif

        @if(auth()->user()?->isAnyAdmin())
        {{-- ── Keuangan ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Keuangan</p>

        <div x-data="{ 
            open: false, 
            check() { this.open = this.$el.querySelector('.active') !== null; } 
        }" x-init="check()" x-on:livewire:navigated.window="setTimeout(() => check(), 50)">
            <button @click="open = !open" class="nav-item w-full" :class="{ 'active': open }" style="justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg></span>
                    Keuangan
                </div>
                <svg class="chevron w-3.5 h-3.5 txt-muted flex-shrink-0" :class="{ 'open': open }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div class="submenu" :class="{ 'open': open }">
                <a href="{{ route('admin.keuangan.master-spp') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.keuangan.master-spp*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Master
                    Data SPP</a>
                <a href="{{ route('admin.keuangan.transaksi-pembayaran') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.keuangan.transaksi-pembayaran*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Transaksi
                    Pembayaran</a>
                <a href="{{ route('admin.keuangan.verifikasi-pembayaran') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.keuangan.verifikasi-pembayaran*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Verifikasi
                    Pembayaran</a>
                <a href="{{ route('admin.keuangan.laporan-keuangan') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.keuangan.laporan-keuangan*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Laporan
                    Keuangan</a>
            </div>
        </div>
        @endif

        @if(auth()->user()?->isSuperAdmin())
        {{-- ── Sarana & Prasarana ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Sarana & Prasarana</p>
        <a href="{{ route('admin.fasilitas') }}" wire:navigate class="nav-item {{ request()->routeIs('admin.fasilitas*') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg></span>
            Fasilitas Sekolah
        </a>
        @endif

        @if(auth()->user()?->isAnyAdmin())
        {{-- ── Kelulusan ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Kelulusan & Alumni</p>
        <a href="{{ route('admin.alumni.jejak-alumni') }}" wire:navigate class="nav-item {{ request()->routeIs('admin.alumni.jejak-alumni*') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                </svg></span>
            Jejak Alumni
        </a>

        {{-- ── Komunikasi & Notifikasi ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Komunikasi</p>
        <a href="{{ route('admin.notifications.index') }}" wire:navigate class="nav-item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg></span>
            Gateway Notifikasi
        </a>
        @endif

        @if(auth()->user()?->isAnyAdmin() || auth()->user()?->hasRole('guru'))
        {{-- Blog --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Blog</p>
        <a href="{{ route('admin.website.blog-artikel') }}" wire:navigate class="nav-item {{ request()->routeIs('admin.website.blog-artikel*') ? 'active' : '' }}">
            <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h9l5 5v9a2 2 0 01-2 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M14 4v5h5M8 13h8M8 17h5" />
                </svg></span>
            Artikel, Tag & Komentar
        </a>
        @endif

        @if(auth()->user()?->isSuperAdmin())
        {{-- ── Website ── --}}
        <p class="txt-muted px-3 pt-4 pb-1"
            style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;">
            Pengaturan Website</p>

        <div x-data="{ 
            open: false, 
            check() { this.open = this.$el.querySelector('.active') !== null; } 
        }" x-init="check()" x-on:livewire:navigated.window="setTimeout(() => check(), 50)">
            <button @click="open = !open" class="nav-item w-full" :class="{ 'active': open }" style="justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="nav-icon"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                        </svg></span>
                    Pengaturan Website
                </div>
                <svg class="chevron w-3.5 h-3.5 txt-muted flex-shrink-0" :class="{ 'open': open }" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div class="submenu" :class="{ 'open': open }">
                <a href="{{ route('admin.website.asset-media') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.asset-media*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Asset Media</a>
                <a href="{{ route('admin.website.galeri-slider') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.galeri-slider*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Galeri
                    & Slider</a>
                <a href="{{ route('admin.website.modal-pengunjung') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.modal-pengunjung*') ? 'active' : '' }}"><span style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Modal Pengunjung</a>
                <a href="{{ route('admin.website.visi-misi') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.visi-misi*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Visi, Misi & Sambutan</a>
                <a href="{{ route('admin.website.struktur-organisasi') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.struktur-organisasi*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Struktur Organisasi</a>
                <a href="{{ route('admin.website.pengunjung') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.pengunjung*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Pengunjung Website</a>
                <a href="{{ route('admin.website.pengaturan-umum') }}" wire:navigate class="sub-item {{ request()->routeIs('admin.website.pengaturan-umum*') ? 'active' : '' }}"><span
                        style="width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.4;"></span>Pengaturan
                    Umum</a>
            </div>
        </div>
        @endif
    </nav>

    {{-- User bottom --}}
    <div class="px-4 py-4" style="border-top:1px solid rgba(99,102,241,0.10);">
        <div style="display:flex;align-items:center;gap:10px;white-space:nowrap;">
            <a href="{{ route('admin.profile') }}" wire:navigate title="Buka Profil Saya" style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;text-decoration:none;" class="hover:opacity-80 transition-opacity">
                <div
                    style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:12px;flex-shrink:0;">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 2)) }}
                </div>
                <div style="flex:1;min-width:0;">
                    <p class="txt-primary"
                        style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ auth()->user()->name ?? 'Pengguna' }}
                    </p>
                    <p class="txt-muted" style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ auth()->user()->email ?? '' }}
                    </p>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" style="flex-shrink:0;">
                @csrf
                <button type="submit" title="Logout"
                    style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.18);border-radius:8px;padding:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background 0.2s;"
                    onmouseover="this.style.background='rgba(239,68,68,0.16)'"
                    onmouseout="this.style.background='rgba(239,68,68,0.08)'">
                    <svg style="width:15px;height:15px;color:#ef4444;" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
