# Task Duitku (Laravel)

Status terakhir: Task 1 sampai Task 9 selesai.

## Task 1 — Fondasi & Dashboard nyata — `[x] SELESAI`
- [x] Laravel 13 + MySQL + migrasi skema + impor data Supabase (users, profiles, categories, transactions, recurring_transactions).
- [x] Login Google (Socialite), logout, pembuatan `profiles` default.
- [x] Layout/tema Blade mengikuti React (token warna, dark mode, dock, action hub).
- [x] `FinancialCycleService` — siklus gaji berdasarkan `profiles.payday` (aman untuk bulan pendek).
- [x] `DashboardService` — saldo, pemasukan/pengeluaran, dompet cash/bank (termasuk mutasi `[KELUAR]`/`[MASUK]`), monitoring budget, budget kritis ≥80%, `hasInputToday`, tagihan rutin pending.
- [x] Semua data dashboard ter-scope `user_id` user yang login (scope `forUser` di trait `BelongsToUser`).
- [x] Helper DRY: `Currency::rupiah`, `User::avatarUrl`.
- [x] Test feature dashboard + siklus gaji; guard sqlite aktif.

## Task 2 — Halaman Laporan nyata — `[x] SELESAI`
- [x] Filter tanggal (default mengikuti siklus gaji user), tipe, kategori, metode, dan pencarian.
- [x] Pagination hasil transaksi (20 per halaman, mempertahankan query filter).
- [x] Ringkasan netto, masuk, keluar, mutasi (mutasi hanya dihitung sisi `[KELUAR]`).
- [x] Hapus transaksi (soft delete; mutasi menghapus kedua sisi lewat `related_id`), ter-scope user login.
- [x] Tombol bayar tagihan rutin pending di dashboard (buat transaksi pengeluaran `[Rutin]`).
- [x] Test feature Laporan & pembayaran tagihan rutin (isolasi user, filter, ringkasan, pagination, hapus).
- Catatan: tombol/tautan edit transaksi dari Laporan dikerjakan di Task 3 setelah form input nyata tersedia.

## Task 3 — Input transaksi & mutasi nyata — `[x] SELESAI`
- [x] Install `livewire/livewire`.
- [x] Form pemasukan/pengeluaran: validasi nominal/tanggal/kategori per tipe/metode, saran catatan.
- [x] Form mutasi: simpan 2 baris dalam `DB::transaction` + `related_id`, edit/hapus kedua sisi.
- [x] Otorisasi: user hanya bisa mengubah/menghapus datanya sendiri.
- [x] Hubungkan tombol edit dari halaman Laporan ke form edit.
- Catatan: form Livewire memakai layout `layouts.app` (`{{ $slot }}`); route edit/baru transaksi & mutasi memakai komponen full-page; test feature Livewire mencakup validasi, edit, hapus, isolasi user, dan tampering ID.

## Task 4 — Kategori & tagihan rutin nyata — `[x] SELESAI`
- [x] CRUD kategori (soft delete), ikon/warna/budget.
- [x] CRUD tagihan rutin + toggle `is_active` + `last_processed_at`.
- Catatan: route `/kategori` memakai komponen full-page `SettingsManager` dengan tab Kategori/Rutin, pencarian, modal tambah/ubah, konfirmasi hapus, pemakaian budget dari siklus gaji aktif, dan semua query ter-scope user login. Metode pembayaran tagihan rutin (transfer/cash) bisa dipilih; `last_processed_at` tidak direset saat edit.

## Task 5 — Halaman Statistik nyata — `[x] SELESAI`
- [x] Agregasi pengeluaran/pemasukan per kategori dalam rentang siklus gaji.
- [x] Ringkasan rata-rata harian dan kategori terbesar.
- [x] Tab/switch pengeluaran vs pemasukan.
- Catatan: `StatistikService` + `StatistikController` (`/statistik?type=pemasukan`), grafik donat SVG tanpa library tambahan, kategori kosong/terhapus masuk `Lainnya`, semua query ter-scope user login dan dibatasi siklus gaji.

## Task 6 — AI Coach — `[x] SELESAI`
- [x] Port `api/gemini-coach.js` ke `App\Services\GeminiCoachService`.
- [x] Route internal + rate limit + API key hanya di server (`.env`).
- [x] Cache saran sesuai hash budget seperti versi React.
- Catatan: endpoint `POST /ai-coach` (`AiCoachController`, throttle 10/menit) memakai `critical_budgets` user login; cache server per user + hash kategori/persentase (6 jam default via `GEMINI_CACHE_TTL`), fallback tanpa menyimpan cache saat konfigurasi kosong/gagal, dashboard memuat saran via JS dengan penanda bold aman.

## Task 7 — Pengaturan profil / tanggal gajian — `[x] SELESAI`
- [x] UI ubah `profiles.payday` (user baru dari Google default `payday=1`).
- Catatan: tab `Profil` di halaman Pengaturan (`SettingsManager`) memuat pilihan tanggal gajian 1–31, menampilkan siklus aktif, memvalidasi rentang, dan membuat `profiles` bila belum ada (`updateOrCreate` untuk user login). Tanggal 29–31 tetap aman untuk bulan pendek lewat `FinancialCycleService`.

## Task 8 — Pembersihan — `[x] SELESAI`
- [x] Hapus `DummyPageController` + data dummy.
- [x] Hapus/migrasikan test dummy, update test end-to-end dengan data real.
- Catatan: `DummyPageController`, view dummy (`kategori`, `transaksi`, `mutasi`), dan komponen `page-header` yang tidak terpakai sudah dihapus. `PreviewPagesTest` dimigrasikan menjadi `AppPagesTest` yang menguji halaman login serta seluruh halaman utama memakai data nyata dan isolasi antar-user.

## Task 9 — PWA (opsional) — `[x] SELESAI`
- [x] Manifest + service worker (bypass `/livewire/update`, POST, logout), ikon.
- Catatan: `public/manifest.webmanifest` + ikon PNG 192/512/maskable/apple-touch + `favicon.ico`; `public/sw.js` hanya meng-cache aset statis `/build/assets` & `/icons`, navigasi network-only dengan fallback `public/offline.html`, dan bypass non-GET, `/livewire*`, `/logout`, `/auth*`, `/ai-coach`, serta header `X-Livewire`. Registrasi SW di `app.js`, head PWA dipasang lewat `partials/pwa-head` di layout aplikasi & halaman login, diuji di `PwaTest`.
