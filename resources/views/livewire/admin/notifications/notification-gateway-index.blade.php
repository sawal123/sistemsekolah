<div class="flex flex-col gap-6 pb-20 p-4 md:p-8">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h1 class="txt-primary text-2xl font-extrabold tracking-tight">Gateway Notifikasi Multi-Channel</h1>
            <p class="txt-muted text-sm mt-1">Kelola pengiriman otomatis WhatsApp dan Email untuk pembayaran SPP, verifikasi bukti transfer, dan kelulusan PPDB.</p>
        </div>

        <div class="inline-flex rounded-xl p-1 bg-slate-100/80 dark:bg-white/5 border border-slate-200/80 dark:border-white/10">
            <button type="button" wire:click="setTab('settings')"
                class="px-4 py-2 text-xs font-bold rounded-lg transition-all duration-200 cursor-pointer {{ $activeTab === 'settings' ? 'bg-indigo-600 text-white shadow-xs' : 'txt-muted hover:txt-primary' }}">
                Konfigurasi Gateway
            </button>
            <button type="button" wire:click="setTab('logs')"
                class="px-4 py-2 text-xs font-bold rounded-lg transition-all duration-200 cursor-pointer {{ $activeTab === 'logs' ? 'bg-indigo-600 text-white shadow-xs' : 'txt-muted hover:txt-primary' }}">
                Riwayat Pengiriman ({{ $stats['total'] }})
            </button>
        </div>
    </div>

    {{-- Ringkasan Metrik Pengiriman --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card class="p-5 border border-slate-200/60 dark:border-white/10">
            <p class="text-xs font-semibold uppercase tracking-wider txt-muted">Total Notifikasi</p>
            <p class="mt-2 text-2xl font-extrabold txt-primary tabular-nums">{{ number_format($stats['total']) }}</p>
            <p class="mt-1 text-xs txt-muted">WhatsApp & Email tercatat</p>
        </x-ui.card>

        <x-ui.card class="p-5 border border-emerald-500/20">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Terkirim</p>
            <p class="mt-2 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($stats['sent']) }}</p>
            <p class="mt-1 text-xs txt-muted">Berhasil diproses gateway</p>
        </x-ui.card>

        <x-ui.card class="p-5 border border-amber-500/20">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Dalam Antrean</p>
            <p class="mt-2 text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($stats['queued']) }}</p>
            <p class="mt-1 text-xs txt-muted">Menunggu worker queue</p>
        </x-ui.card>

        <x-ui.card class="p-5 border border-rose-500/20">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Gagal</p>
            <p class="mt-2 text-2xl font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($stats['failed']) }}</p>
            <p class="mt-1 text-xs txt-muted">Periksa log & token API</p>
        </x-ui.card>
    </div>

    @if($activeTab === 'settings')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Form Konfigurasi Utama (2 Kolom) --}}
            <form wire:submit="saveSettings" class="lg:col-span-2 space-y-6">
                {{-- Kanal WhatsApp & Email --}}
                <x-ui.card class="p-6 border border-slate-200/60 dark:border-white/10 space-y-5">
                    <div>
                        <h2 class="text-base font-bold txt-primary">Pengaturan Kanal Pengiriman</h2>
                        <p class="text-xs txt-muted mt-0.5">Pilih provider WhatsApp Gateway dan aktifkan kanal yang digunakan sekolah.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200/80 dark:border-white/10 bg-white/40 dark:bg-white/[0.02] cursor-pointer">
                            <input type="checkbox" wire:model="notif_wa_enabled" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <p class="text-sm font-bold txt-primary">Aktifkan WhatsApp Gateway</p>
                                <p class="text-xs txt-muted mt-0.5">Kirim pesan otomatis ke nomor orang tua / pendaftar PPDB.</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-4 rounded-xl border border-slate-200/80 dark:border-white/10 bg-white/40 dark:bg-white/[0.02] cursor-pointer">
                            <input type="checkbox" wire:model="notif_email_enabled" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <p class="text-sm font-bold txt-primary">Aktifkan Notifikasi Email</p>
                                <p class="text-xs txt-muted mt-0.5">Driver aktif: <span class="font-mono font-semibold">{{ $mailDriver }}</span> ({{ $mailFrom }}).</p>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <div>
                            <x-ui.label value="Provider WhatsApp Gateway" required />
                            <select wire:model.live="notif_wa_driver"
                                class="mt-1 w-full rounded-xl border border-slate-300 dark:border-white/10 bg-white/80 dark:bg-slate-900/60 px-3.5 py-2.5 text-sm txt-primary focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                <option value="log">Mode Simulasi / Log (Tanpa Biaya API)</option>
                                <option value="fonnte">Fonnte (api.fonnte.com)</option>
                                <option value="wablas">Wablas (REST API)</option>
                            </select>
                            <x-ui.input-error for="notif_wa_driver" />
                        </div>

                        <div>
                            <x-ui.label value="Nomor HP Pengirim (Opsional)" />
                            <x-ui.input wire:model="notif_wa_sender" type="text" placeholder="Contoh: 081234567890" />
                            <x-ui.input-error for="notif_wa_sender" />
                        </div>

                        @if($notif_wa_driver !== 'log')
                            <div>
                                <x-ui.label value="API Token / Authorization Key" />
                                <x-ui.input wire:model="notif_wa_api_token" type="password" placeholder="Masukkan token dari dashboard provider..." autocomplete="off" />
                                <x-ui.input-error for="notif_wa_api_token" />
                            </div>

                            <div>
                                <x-ui.label value="Endpoint Custom (Opsional)" />
                                <x-ui.input wire:model="notif_wa_endpoint" type="url" placeholder="Kosongkan untuk URL default provider" />
                                <x-ui.input-error for="notif_wa_endpoint" />
                            </div>
                        @endif
                    </div>
                </x-ui.card>

                {{-- Trigger Event Otomatis --}}
                <x-ui.card class="p-6 border border-slate-200/60 dark:border-white/10 space-y-4">
                    <div>
                        <h2 class="text-base font-bold txt-primary">Trigger Event Otomatis</h2>
                        <p class="text-xs txt-muted mt-0.5">Atur peristiwa apa saja yang secara otomatis mengirimkan notifikasi ke siswa/wali murid.</p>
                    </div>

                    <div class="divide-y divide-slate-200/60 dark:divide-white/5">
                        @foreach([
                            'notif_event_payment_approved' => ['title' => 'Pembayaran Transfer Disetujui', 'desc' => 'Kirim konfirmasi kuitansi digital saat admin kasir menyetujui bukti bayar siswa.'],
                            'notif_event_payment_rejected' => ['title' => 'Bukti Pembayaran Ditolak', 'desc' => 'Beritahukan alasan penolakan kasir agar siswa dapat segera mengunggah ulang.'],
                            'notif_event_payment_cash' => ['title' => 'Pembayaran Tunai di Loket Kasir', 'desc' => 'Kirim ringkasan kuitansi saat transaksi SPP tunai dicatat di loket sekolah.'],
                            'notif_event_invoice_reminder' => ['title' => 'Pengingat Tagihan SPP Jatuh Tempo', 'desc' => 'Broadcast berkala melalui perintah scheduler untuk tagihan belum lunas.'],
                            'notif_event_ppdb_accepted' => ['title' => 'Kelulusan Seleksi PPDB', 'desc' => 'Kirim ucapan selamat & instruksi daftar ulang saat status pendaftar diubah menjadi Diterima.'],
                        ] as $prop => $meta)
                            <label class="flex items-center justify-between gap-4 py-3.5 cursor-pointer">
                                <div>
                                    <p class="text-sm font-semibold txt-primary">{{ $meta['title'] }}</p>
                                    <p class="text-xs txt-muted mt-0.5">{{ $meta['desc'] }}</p>
                                </div>
                                <input type="checkbox" wire:model="{{ $prop }}" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </label>
                        @endforeach
                    </div>

                    <div class="pt-3 flex justify-end">
                        <x-ui.button type="submit" variant="primary">
                            Simpan Konfigurasi Gateway
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </form>

            {{-- Panel Samping: Uji Coba Pengiriman & Command Info --}}
            <div class="space-y-6">
                <x-ui.card class="p-6 border border-slate-200/60 dark:border-white/10 space-y-4">
                    <div>
                        <h2 class="text-base font-bold txt-primary">Uji Coba Koneksi Gateway</h2>
                        <p class="text-xs txt-muted mt-0.5">Kirim satu pesan percobaan untuk memverifikasi konfigurasi sebelum aktif di produksi.</p>
                    </div>

                    <form wire:submit="sendTest" class="space-y-4">
                        <div>
                            <x-ui.label value="Kanal Uji Coba" />
                            <select wire:model.live="testChannel"
                                class="mt-1 w-full rounded-xl border border-slate-300 dark:border-white/10 bg-white/80 dark:bg-slate-900/60 px-3.5 py-2.5 text-sm txt-primary focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                <option value="whatsapp">WhatsApp ({{ strtoupper($notif_wa_driver) }})</option>
                                <option value="email">Email ({{ strtoupper($mailDriver) }})</option>
                            </select>
                        </div>

                        <div>
                            <x-ui.label :value="$testChannel === 'email' ? 'Alamat Email Tujuan' : 'Nomor WhatsApp Tujuan'" required />
                            <x-ui.input
                                wire:model="testTarget"
                                :type="$testChannel === 'email' ? 'email' : 'text'"
                                :placeholder="$testChannel === 'email' ? 'contoh@sekolah.sch.id' : '081234567890'"
                            />
                            <x-ui.input-error for="testTarget" />
                        </div>

                        <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                            Kirim Pesan Uji Coba
                        </x-ui.button>
                    </form>
                </x-ui.card>

                <x-ui.card class="p-5 border border-slate-200/60 dark:border-white/10 space-y-3">
                    <h3 class="text-sm font-bold txt-primary">Pengingat Tagihan Berkala</h3>
                    <p class="text-xs txt-muted leading-relaxed">
                        Untuk menjadwalkan pengingat otomatis tagihan SPP yang mendekati jatuh tempo, jalankan perintah Artisan berikut via Cron / Scheduler:
                    </p>
                    <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 text-[11px] font-mono overflow-x-auto">php artisan notifications:send-invoice-reminders --days=3</pre>
                    <p class="text-[11px] txt-muted">Sistem otomatis mencegah pengiriman ganda pada tagihan yang sama dalam 7 hari terakhir.</p>
                </x-ui.card>
            </div>
        </div>
    @else
        {{-- Tab Riwayat Pengiriman --}}
        <x-ui.card class="p-6 border border-slate-200/60 dark:border-white/10 space-y-5">
            <div class="flex flex-col md:flex-row gap-3 justify-between">
                <div class="flex-1 max-w-md">
                    <x-ui.input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama penerima, nomor HP, email, atau isi pesan..." />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="filterChannel"
                        class="rounded-xl border border-slate-300 dark:border-white/10 bg-white/80 dark:bg-slate-900/60 px-3 py-2 text-xs font-semibold txt-primary">
                        <option value="">Semua Kanal</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                    </select>

                    <select wire:model.live="filterStatus"
                        class="rounded-xl border border-slate-300 dark:border-white/10 bg-white/80 dark:bg-slate-900/60 px-3 py-2 text-xs font-semibold txt-primary">
                        <option value="">Semua Status</option>
                        <option value="sent">Terkirim</option>
                        <option value="queued">Antrean</option>
                        <option value="failed">Gagal</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/70 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider txt-muted">
                            <th class="py-3 pr-4">Waktu</th>
                            <th class="py-3 px-3">Event & Kanal</th>
                            <th class="py-3 px-3">Penerima</th>
                            <th class="py-3 px-3">Ringkasan Pesan</th>
                            <th class="py-3 pl-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/50 dark:divide-white/5 text-sm">
                        @forelse($logs as $log)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="py-3.5 pr-4 whitespace-nowrap text-xs txt-muted tabular-nums">
                                    {{ $log->created_at->format('d/m/Y H:i') }}
                                    @if($log->unit)
                                        <div class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 mt-0.5">{{ $log->unit->kode }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <p class="text-xs font-bold txt-primary">{{ $log->event_label }}</p>
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $log->channel === 'whatsapp' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' }}">
                                        {{ $log->channel }} · {{ $log->provider }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3">
                                    <p class="text-xs font-semibold txt-primary">{{ $log->recipient_name ?: '-' }}</p>
                                    <p class="text-xs txt-muted font-mono">{{ $log->recipient_target }}</p>
                                </td>
                                <td class="py-3.5 px-3 max-w-md">
                                    @if($log->subject)
                                        <p class="text-xs font-semibold txt-primary truncate">{{ $log->subject }}</p>
                                    @endif
                                    <p class="text-xs txt-muted line-clamp-2">{{ $log->message }}</p>
                                    @if($log->status === 'failed' && $log->response_payload)
                                        <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1 font-mono truncate">{{ $log->response_payload }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                    @php
                                        $badgeClass = match ($log->status) {
                                            'sent' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                                            'queued' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                                            'failed' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                                            default => 'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20',
                                        };
                                        $statusLabel = match ($log->status) {
                                            'sent' => 'Terkirim',
                                            'queued' => 'Antrean',
                                            'failed' => 'Gagal',
                                            default => ucfirst($log->status),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center">
                                    <p class="text-sm font-semibold txt-primary">Belum ada riwayat pengiriman notifikasi</p>
                                    <p class="text-xs txt-muted mt-1">Riwayat akan tercatat otomatis saat pembayaran diverifikasi, kelulusan PPDB ditetapkan, atau pesan uji coba dikirim.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="pt-3 border-t border-slate-200/60 dark:border-white/10">
                    {{ $logs->links() }}
                </div>
            @endif
        </x-ui.card>
    @endif
</div>
