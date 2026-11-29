<div class="space-y-5">
    <div>
        <p class="text-sm font-bold text-blue-700">AKADEMIK SAYA</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Kelas & Mata Pelajaran</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $tahunAjaran ? $tahunAjaran->tahun.' · '.$tahunAjaran->semester : 'Tahun ajaran belum aktif' }}</p>
    </div>

    @if($rombel)
        <section class="rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-700 p-5 text-white shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Kelas Aktif</p>
                    <h2 class="mt-1 text-2xl font-extrabold">{{ $rombel->kelas?->nama_kelas }}</h2>
                </div>
                <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-bold text-white backdrop-blur-xs">
                    {{ $rombel->kelas?->jurusan?->nama_jurusan ?? $siswa->jenjang }}
                </span>
            </div>
            <p class="mt-3 text-sm text-blue-50">
                Wali Kelas: <span class="font-semibold text-white">{{ $rombel->waliKelas?->user?->name ?? 'Belum ditentukan' }}</span>
            </p>
        </section>
    @else
        <section class="rounded-2xl border border-orange-200 bg-orange-50 p-5 text-sm text-orange-800">
            Belum ada rombel aktif untuk tahun ajaran ini. Hubungi administrasi sekolah.
        </section>
    @endif

    {{-- Kartu e-Rapor Digital --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">e-Rapor Digital</h2>
                    @if($rapor && $rapor->is_locked)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                            Resmi Dipublikasikan
                        </span>
                    @elseif($rapor)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700 border border-amber-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            Dalam Rekapitulasi
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">
                            Belum Diterbitkan
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500">
                    Dokumen hasil belajar resmi semester {{ $tahunAjaran?->semester ?? '-' }} Tahun Ajaran {{ $tahunAjaran?->tahun ?? '-' }}.
                </p>
            </div>

            <div>
                @if($rapor && $rapor->is_locked)
                    <a href="{{ route('siswa.e-rapor.unduh', ['ta' => $tahunAjaran?->id]) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 active:scale-95">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Unduh e-Rapor PDF
                    </a>
                @elseif($rapor)
                    <button type="button"
                            disabled
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        Menunggu Penguncian Rapor
                    </button>
                @else
                    <span class="text-xs text-slate-400 italic">Belum tersedia</span>
                @endif
            </div>
        </div>
    </section>

    {{-- Ringkasan Presensi Bulanan --}}
    <section class="grid grid-cols-4 gap-2">
        @foreach(['hadir' => ['label' => 'Hadir', 'color' => 'text-emerald-700 bg-emerald-50 border-emerald-100'], 'izin' => ['label' => 'Izin', 'color' => 'text-blue-700 bg-blue-50 border-blue-100'], 'sakit' => ['label' => 'Sakit', 'color' => 'text-amber-700 bg-amber-50 border-amber-100'], 'alpa' => ['label' => 'Alpa', 'color' => 'text-rose-700 bg-rose-50 border-rose-100']] as $key => $meta)
            <div class="rounded-xl border {{ $meta['color'] }} p-3 text-center">
                <p class="text-lg font-extrabold">{{ $attendance->$key ?? 0 }}</p>
                <p class="text-[10px] font-bold uppercase tracking-wide opacity-80">{{ $meta['label'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Jadwal & Mata Pelajaran --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="font-extrabold text-slate-900">Jadwal & Mata Pelajaran</h2>
        <div class="mt-4 space-y-3">
            @forelse($jadwal as $item)
                <article class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 transition hover:bg-slate-100/70">
                    <div class="w-16 shrink-0 text-xs font-extrabold text-blue-700">
                        {{ $item->hari }}<br>
                        <span class="text-slate-500 font-semibold">{{ \Carbon\Carbon::parse($item->jam_mulai)->format('H:i') }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-extrabold text-slate-800">{{ $item->mapel?->nama_mapel }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $item->guru?->user?->name ?? 'Guru belum ditentukan' }} · {{ $item->ruangan?->nama_ruangan ?? 'Ruang kelas' }}
                        </p>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">Jadwal belum tersedia untuk kelas ini.</p>
            @endforelse
        </div>
    </section>
</div>
