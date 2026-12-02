# DESIGN.md — Design System & Visual Direction (Anti-Slop Standard)

> Dokumen spesifikasi arah desain visual (*Design Direction & Taste*) untuk **Sistem Informasi Sekolah**.  
> Mengacu pada prinsip kualitas dan kurasi antislop: [miqdadbadjuber/anti-slop](https://github.com/miqdadbadjuber/anti-slop).  
>  
> **Aturan Agen**: Baca file ini untuk mendapatkan arah estetika, identitas, token warna, tipografi, dan hierarki komponen. Gunakan `antislop.md` sebagai saringan (*filter*) kualitas agar antarmuka terhindar dari AI slop (gradien klise, metrik palsu, copy generik, dan kontras buruk).

---

## 1. Identitas & Karakter Produk (Identity & Thesis)

- **Produk:** Sistem Informasi Sekolah (Sistem ERP & Manajemen Akademik Multi-Jenjang: SD, SMP, SMA, SMK).
- **Pengguna:** Administrator Yayasan/Sekolah, Kepala Sekolah, Bendahara/Kasir Keuangan, Guru/Wali Kelas, Calon Siswa (PPDB), Siswa, dan Orang Tua Siswa.
- **Kepribadian Visual (*Personality*):**
  - **Profesional & Terpercaya:** Antarmuka aplikasi kerja institusi pendidikan yang solid, berwibawa, dan aman.
  - **Fungsional & Fokus Data:** Mengutamakan keterbacaan data numerik, tabel nilai, status SPP, absensi, dan alur transaksi kasir tanpa distraksi visual yang tidak perlu.
  - **Modern & Elegan:** Menggunakan aksen Glassmorphism terukur dengan saturasi tinggi, latar belakang mesh gradient lembut, dan kontras teks tajam yang nyaman untuk pemakaian berjam-jam (tersedia mode Terang & Gelap).
  - **Bukan Template AI Murahan:** Tidak menggunakan copy klise ("Revolusi pendidikan generasi masa depan ✨"), tidak menggunakan floating pills tanpa konteks, dan tidak menggunakan tombol gradien pelangi yang mencolok mata.

---

## 2. Pengaturan Dials (Anti-Slop Liveliness Dials)

Setiap pengembangan antarmuka pada proyek ini wajib mematuhi konfigurasi tiga dial:

`Dial: ENERGY 2 / RHYTHM 2 / MOTION 1`

| Dial | Level | Definisi Implementasi |
| :--- | :---: | :--- |
| **ENERGY** | **2 (Balanced)** | Seimbang antara profesionalisme kasir/tata usaha dan kesegaran visual modern. Warna aksen tajam (Indigo/Violet) digunakan secara spesifik untuk titik fokus (tombol primer, link aktif, status penting). |
| **RHYTHM** | **2 (Structured Modular)** | Tata letak berbobot grid modular dengan padding konsisten (`p-5`, `p-6`). Setiap kartu informasi memiliki tujuan jelas. Tidak menggunakan ritme template berulang seragam tanpa variasi isi. |
| **MOTION** | **1 (Subtle & Functional)** | Animasi mikro halus 150ms–250ms (`transition-all duration-200 ease-in-out`) hanya untuk hover tombol, fokus input, transisi drawer sidebar, dan modal dialog. Dilarang menggunakan animasi berputar, memantul (*bounce*), atau parallax yang mengganggu konsentrasi kerja. |

---

## 3. Palet Warna & Token Visual (Color System)

Sistem Informasi Sekolah menggunakan palet warna terstandarisasi untuk mode terang (*Light Mode*) dan mode gelap (*Dark Mode*):

### A. Latar Belakang & Permukaan (Surfaces)
- **Light Canvas:** `#dde4f5` dengan latar radial mesh gradient:
  - `radial-gradient(ellipse 80% 60% at 15% 10%, rgba(99, 102, 241, 0.28) 0%, transparent 60%)`
  - `radial-gradient(ellipse 60% 50% at 85% 85%, rgba(139, 92, 246, 0.22) 0%, transparent 55%)`
- **Dark Canvas:** `#0c0e1a` dengan deep indigo mesh gradient:
  - `radial-gradient(ellipse 80% 60% at 15% 10%, rgba(99, 102, 241, 0.20) 0%, transparent 60%)`
- **Glassmorphism Surface (`.glass`):**
  - **Light Mode:** `rgba(255, 255, 255, 0.55)` · `backdrop-filter: blur(5px) saturate(180%)` · Border: `1px solid rgba(255, 255, 255, 0.7)`
  - **Dark Mode:** `rgba(15, 17, 35, 0.65)` · `backdrop-filter: blur(20px) saturate(160%)` · Border: `1px solid rgba(255, 255, 255, 0.08)`
- **Sidebar Surface (`.glass-sidebar`):**
  - **Light:** `rgba(255, 255, 255, 0.60)` · Blur 24px
  - **Dark:** `rgba(10, 12, 26, 0.85)` · Blur 24px

### B. Warna Aksen & Identitas (Primary Brand)
- **Primary Indigo:**
  - Default: `#4f46e5` (`indigo-600`)
  - Hover: `#4338ca` (`indigo-700`)
  - Soft Tint / Glow: `rgba(99, 102, 241, 0.15)`
  - Light Accent: `#6366f1` (`indigo-500`)
- **Secondary Violet:**
  - Default: `#7c3aed` (`purple-600`)
  - Gradient Combo: `from-indigo-500 to-purple-600` (hanya untuk tombol CTA primer dan kartu header utama)

### C. Warna Status Fungsional (Semantics)
- **Success / Lunas / Hadir:**
  - Teks / Ikon: Emerald 400 (`#34d399`) / Emerald 600 (`#059669`)
  - Background Badge: `bg-emerald-500/15` · Border: `border-emerald-500/30`
- **Warning / Menunggu / Izin / Sakit:**
  - Teks / Ikon: Amber 400 (`#fbbf24`) / Amber 600 (`#d97706`)
  - Background Badge: `bg-amber-500/15` · Border: `border-amber-500/30`
- **Danger / Ditolak / Menunggak / Alpha:**
  - Teks / Ikon: Rose 400 (`#fb7185`) / Red 600 (`#dc2626`)
  - Background Badge: `bg-rose-500/15` · Border: `border-rose-500/30`
- **Info / Unit / Kategori:**
  - Teks / Ikon: Sky 400 (`#38bdf8`) / Blue 500 (`#3b82f6`)
  - Background Badge: `bg-blue-500/15`

### D. Tipografi & Kontras Teks
- **Teks Primer (`.txt-primary`):**
  - Light: `#0f172a` (Slate 900)
  - Dark: `#ffffff` / `#f8fafc` (Slate 50)
- **Teks Sekunder (`.txt-secondary`):**
  - Light: `#334155` (Slate 700)
  - Dark: `#cbd5e1` (Slate 300)
- **Teks Keterangan / Muted (`.txt-muted`):**
  - Light: `#64748b` (Slate 500)
  - Dark: `#94a3b8` (Slate 400)

---

## 4. Tipografi (Typography Hierarchy)

- **Font Family Utama:** `'Plus Jakarta Sans', sans-serif`
- **Prinsip Tipografi:** Tidak menggunakan font dekoratif berlebihan. Mengedepankan angka terstruktur (*tabular figures*) untuk laporan keuangan dan nilai rapor.

| Tingkat | Kelas Tailwind | Ukuran / Bobot | Kegunaan |
| :--- | :--- | :--- | :--- |
| **Judul Halaman** | `text-2xl font-extrabold tracking-tight` | 24px (800) | Judul utama setiap modul (`Verifikasi Pembayaran`, `Transaksi Pembayaran`) |
| **Sub-Judul Halaman** | `text-sm txt-muted` | 14px (400) | Penjelasan singkat fungsi modul di bawah judul |
| **Header Kartu / Modul** | `text-base font-bold txt-primary` | 16px (700) | Judul kartu atau section internal |
| **Teks Label / TH Tabel** | `text-xs font-semibold uppercase tracking-wider txt-muted` | 12px (600) | Header kolom tabel & label form input |
| **Konten Tabel & Body** | `text-sm txt-primary font-medium` | 14px (500) | Nilai, nama siswa, deskripsi transaksi |
| **Angka Metrik Kasir** | `text-2xl font-black` | 24px (900) | Nominal Rp kasir, jumlah transaksi, ringkasan saldo |
| **Badge / Metadata** | `text-[10px] / text-xs font-bold` | 10px-12px (700) | Status Lunas, Jenjang SD/SMP/SMA/SMK, tanggal |

---

## 5. Tata Letak, Elevasi, & Radius (Layout & Geometry)

- **Radius Sudut (*Border Radius*):**
  - Kartu Utama / Modal: `rounded-2xl` (16px)
  - Input / Tombol / Dropdown: `rounded-xl` (12px)
  - Badge / Tag Kecil: `rounded-md` atau `rounded-lg` (6px–8px)
  - Avatar / Tombol Icon Bulat: `rounded-full` atau `rounded-xl`
- **Border & Garis Pemisah:**
  - Hindari garis border hitam pekat yang kaku.
  - Gunakan border transparan halus: `border border-indigo-500/10` atau `border-white/10`.
  - Pemisah baris tabel: `divide-y divide-indigo-500/10` atau `border-b border-white/[0.04]`.
- **Elevasi & Bayangan (*Shadows*):**
  - Bayangan lembut terpadu: `shadow-sm`, `shadow-md`, atau `shadow-lg shadow-indigo-500/20` untuk aksi primer.
  - Hindari drop shadow hitam pekat (*harsh black shadow*).

---

## 6. Pola Komponen Khusus Sistem Sekolah

### A. Loket Transaksi & Kasir Pembayaran (POS Terminal)
- **Dua Kondisi Layar:**
  1. *Belum Ada Siswa Dipilih:* Tampilkan Beranda Kasir aktif (ringkasan penerimaan hari ini, kartu pilih cepat siswa aktif tanpa perlu mengetik, dan riwayat transaksi terbaru beserta tombol cetak kuitansi). Dilarang menyisakan kotak kosong abu-abu mati.
  2. *Siswa Dipilih:* Tampilkan identitas siswa lengkap, panel total pembayaran, matriks kalender SPP 12 bulan (hijau lunas, oranye tunggakan), dan tagihan lain yang bisa langsung dipilih.
- **Cetak Kuitansi:** Wajib menggunakan tautan native `<a href="..." target="_blank">` agar tidak diblokir oleh fitur *Pop-up Blocker* pada browser peramban modern.

### B. Tabel Data Akademik & Civitas
- Kolom tabel wajib memuat avatar inisial berwarna sesuai jenjang/unit, nama lengkap, NIS/NIP, kelas, serta tombol aksi cepat (Edit, Detail, Mutasi).
- Aksi destruktif (Nonaktifkan, Hapus, Pindah Rombel) wajib meminta konfirmasi modal dan mencatat audit status secara aman sesuai aturan emas `AGENTS.md`.

### C. Formulir Input & Validasi
- Label diletakkan di atas input secara konsisten.
- State fokus wajib menampilkan ring warna aksen yang jelas (`focus:ring-2 focus:ring-indigo-500/40`).
- Validasi gagal (*error message*) tampil tepat di bawah field dengan warna `text-red-500` / `text-rose-400` dan teks yang jelas.

---

## 7. Panduan Copywriting (Bebas Slop AI)

- **Bahasa Resmi:** Bahasa Indonesia baku, ramah, lugas, dan profesional untuk lingkungan institusi pendidikan.
- **Hindari AI Cliché:**
  - ❌ *"Rasakan revolusi digital akademik terpadu yang memukau"*
  - ✅ *"Kelola data akademik, tagihan SPP, dan kenaikan kelas siswa secara akurat."*
  - ❌ *"Tingkatkan potensi tak terbatas civitas sekolah Anda dengan teknologi next-gen"*
  - ✅ *"Verifikasi bukti transfer dari portal siswa untuk mencatat pembayaran pada buku besar."*
- **Empty State Cerdas:**
  - Jika data kosong, selalu beri tahu **mengapa** kosong dan **bagaimana** cara mengisi atau ke mana langkah selanjutnya (misal: tombol *"Buka Kasir Loket"* atau *"Lihat Semua Riwayat"*). Dilarang menampilkan teks tunggal dingin seperti *"Data tidak ada"*.

---

## 8. Checklist Kelayakan Pengiriman (Delivery Gate)

Sebelum menandai pekerjaan UI selesai, Agen AI wajib memverifikasi:
- [ ] Tidak ada teks berwarna abu-abu redup yang tidak terbaca di atas latar belakang kaca (*contrast check passed*).
- [ ] Bekerja dan tampil rapi baik pada **Mode Terang (*Light*)** maupun **Mode Gelap (*Dark*)**.
- [ ] Tombol cetak dokumen (Kwitansi SPP, e-Rapor, Laporan) membuka PDF dengan parameter ID yang valid tanpa popup-blocker.
- [ ] Arah desain sesuai dengan Dial `ENERGY 2 / RHYTHM 2 / MOTION 1`.
- [ ] Tidak ada placeholder kosong yang membingungkan pengguna tanpa petunjuk navigasi yang jelas.
