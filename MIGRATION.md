# Migrasi Data Supabase ke MySQL

## 1. Isi kredensial di `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=duitku
DB_USERNAME=...
DB_PASSWORD=...

# Ambil dari Supabase: Project Settings -> API -> service_role (bukan anon key)
SUPABASE_URL=https://xxxxxxxx.supabase.co
SUPABASE_SERVICE_ROLE_KEY=...
```

`SUPABASE_SERVICE_ROLE_KEY` diperlukan untuk membaca seluruh data lintas user
(melewati RLS) dan daftar user dari Supabase Auth Admin API.

## 2. Jalankan migrasi skema MySQL

```bash
php artisan migrate
```

Tabel yang dibuat: `profiles`, `categories`, `transactions`,
`recurring_transactions`, plus kolom tambahan di `users`
(`supabase_id`, `google_id`, `avatar`, password nullable).

## 3. Impor data

Uji dulu tanpa menyimpan perubahan:

```bash
php artisan duitku:import-supabase --dry-run
```

Jika sudah sesuai, jalankan impor:

```bash
php artisan duitku:import-supabase
```

Command ini idempoten (aman dijalankan ulang) dan memindahkan:

- `auth.users` Supabase -> `users` (termasuk data Google & avatar)
- `profiles` (kolom `id` Supabase dipetakan ke `user_id` lokal)
- `category` -> `categories`
- `transaction` -> `transactions`
- `recurring_transactions` -> `recurring_transactions`

UUID transaksi/kategori tetap dipertahankan, termasuk `deleted_at`,
`related_id`, dan `last_processed_at`.

> Catatan: importer memakai Supabase REST/Auth Admin API (HTTPS), karena
> ekstensi `pdo_pgsql` belum terpasang di PHP lokal.
