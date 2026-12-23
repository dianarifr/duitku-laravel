<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ImportSupabase extends Command
{
    protected $signature = 'duitku:import-supabase {--dry-run : Tulis ke database lalu rollback di akhir}';

    protected $description = 'Impor skema data (users, profiles, categories, transactions, recurring) dari Supabase ke MySQL';

    private string $url;

    private string $key;

    /** @var array<string, int> */
    private array $userMap = [];

    /** @var array<string, string> */
    private array $categoryIds = [];

    /** @var array<string, int> */
    private array $stats = [];

    /** @var list<string> */
    private array $warnings = [];

    public function handle(): int
    {
        $this->url = (string) config('services.supabase.url');
        $this->key = (string) config('services.supabase.service_role_key');

        if ($this->url === '' || $this->key === '') {
            $this->error('SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY wajib diisi di .env.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info($dryRun ? 'Mode dry-run: semua perubahan akan di-rollback.' : 'Mulai impor data Supabase ke MySQL...');

        DB::beginTransaction();

        try {
            $this->importUsers();
            $this->importProfiles();
            $this->importCategories();
            $this->importTransactions();
            $this->importRecurringTransactions();

            if ($dryRun) {
                DB::rollBack();
                $this->warn('Dry-run selesai. Tidak ada data yang disimpan.');
            } else {
                DB::commit();
                $this->info('Impor selesai.');
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Impor gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['Data', 'Jumlah'], collect($this->stats)->map(fn ($count, $name) => [$name, $count])->values()->all());

        if ($this->warnings !== []) {
            $this->warn('Peringatan ('.count($this->warnings).'):');
            foreach (array_slice($this->warnings, 0, 50) as $warning) {
                $this->line(' - '.$warning);
            }
            if (count($this->warnings) > 50) {
                $this->line(' ... dan '.(count($this->warnings) - 50).' peringatan lain.');
            }
        }

        return self::SUCCESS;
    }

    private function importUsers(): void
    {
        $users = $this->fetchAuthUsers();
        $this->stats['users'] = 0;

        foreach ($users as $user) {
            $supabaseId = $user['id'] ?? null;
            $email = $user['email'] ?? null;

            if (! $supabaseId || ! $email) {
                $this->warnOnce('User tanpa id/email dilewati.');

                continue;
            }

            $meta = is_array($user['user_metadata'] ?? null)
                ? $user['user_metadata']
                : (json_decode((string) ($user['raw_user_meta_data'] ?? '[]'), true) ?: []);

            $name = $meta['full_name'] ?? $meta['name'] ?? strstr($email, '@', true);
            $avatar = $meta['avatar_url'] ?? $meta['picture'] ?? null;
            $googleId = $this->extractGoogleId($user);
            $createdAt = $this->normalizeDate($user['created_at'] ?? null) ?? now()->format('Y-m-d H:i:s');
            $verifiedAt = $this->normalizeDate($user['email_confirmed_at'] ?? $user['confirmed_at'] ?? null);

            $existing = DB::table('users')
                ->where('supabase_id', $supabaseId)
                ->orWhere('email', $email)
                ->first();

            $payload = [
                'name' => $name,
                'email' => $email,
                'supabase_id' => $supabaseId,
                'avatar' => $avatar,
                'email_verified_at' => $verifiedAt,
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ];

            if ($googleId !== null) {
                $payload['google_id'] = $googleId;
            }

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($payload);
                $localId = (int) $existing->id;
            } else {
                $payload['password'] = null;
                $payload['created_at'] = $createdAt;
                $localId = (int) DB::table('users')->insertGetId($payload);
            }

            $this->userMap[$supabaseId] = $localId;
            $this->stats['users']++;
        }
    }

    private function importProfiles(): void
    {
        $rows = $this->fetchTable('profiles');
        $this->stats['profiles'] = 0;

        foreach ($rows as $row) {
            $supabaseUserId = $row['id'] ?? $row['user_id'] ?? null;
            $userId = $this->mapUser($supabaseUserId);

            if (! $userId) {
                $this->warnOnce('Profile tanpa user valid dilewati: '.($supabaseUserId ?? '-'));

                continue;
            }

            $payday = (int) ($row['payday'] ?? 1);
            $payday = max(1, min(31, $payday));

            DB::table('profiles')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'payday' => $payday,
                    'created_at' => $this->normalizeDate($row['created_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'updated_at' => $this->normalizeDate($row['updated_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                ],
            );

            $this->stats['profiles']++;
        }

        // Pastikan setiap user punya profile.
        foreach ($this->userMap as $userId) {
            if (! DB::table('profiles')->where('user_id', $userId)->exists()) {
                DB::table('profiles')->insert([
                    'user_id' => $userId,
                    'payday' => 1,
                    'created_at' => now()->format('Y-m-d H:i:s'),
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function importCategories(): void
    {
        $rows = $this->fetchTable('category');
        $this->stats['categories'] = 0;

        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $userId = $this->mapUser($row['user_id'] ?? null);

            if (! $id || ! $userId) {
                $this->warnOnce('Kategori dilewati (id/user tidak valid): '.($id ?? '-'));

                continue;
            }

            DB::table('categories')->updateOrInsert(
                ['id' => $id],
                [
                    'user_id' => $userId,
                    'name' => $row['name'] ?? '',
                    'type' => $row['type'] ?? 'pengeluaran',
                    'icon' => $row['icon'] ?? null,
                    'color' => $row['color'] ?? null,
                    'budget' => $this->normalizeMoney($row['budget'] ?? 0),
                    'created_at' => $this->normalizeDate($row['created_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'updated_at' => $this->normalizeDate($row['updated_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'deleted_at' => $this->normalizeDate($row['deleted_at'] ?? null),
                ],
            );

            $this->categoryIds[$id] = $id;
            $this->stats['categories']++;
        }
    }

    private function importTransactions(): void
    {
        $rows = $this->fetchTable('transaction');
        $this->stats['transactions'] = 0;

        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $userId = $this->mapUser($row['user_id'] ?? null);

            if (! $id || ! $userId) {
                $this->warnOnce('Transaksi dilewati (id/user tidak valid): '.($id ?? '-'));

                continue;
            }

            $categoryId = $row['category_id'] ?? null;
            if ($categoryId !== null && ! isset($this->categoryIds[$categoryId])) {
                $this->warnOnce('Kategori transaksi tidak ditemukan, category_id dikosongkan: '.$categoryId);
                $categoryId = null;
            }

            DB::table('transactions')->updateOrInsert(
                ['id' => $id],
                [
                    'user_id' => $userId,
                    'category_id' => $categoryId,
                    'amount' => $this->normalizeMoney($row['amount'] ?? 0),
                    'note' => $row['note'] ?? null,
                    'date' => $this->normalizeDateOnly($row['date'] ?? null) ?? now()->toDateString(),
                    'type' => $row['type'] ?? 'pengeluaran',
                    'payment_method' => $row['payment_method'] ?? 'cash',
                    'related_id' => $row['related_id'] ?? null,
                    'created_at' => $this->normalizeDate($row['created_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'updated_at' => $this->normalizeDate($row['updated_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'deleted_at' => $this->normalizeDate($row['deleted_at'] ?? null),
                ],
            );

            $this->stats['transactions']++;
        }
    }

    private function importRecurringTransactions(): void
    {
        $rows = $this->fetchTable('recurring_transactions');
        $this->stats['recurring_transactions'] = 0;

        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $userId = $this->mapUser($row['user_id'] ?? null);

            if (! $id || ! $userId) {
                $this->warnOnce('Tagihan rutin dilewati (id/user tidak valid): '.($id ?? '-'));

                continue;
            }

            $categoryId = $row['category_id'] ?? null;
            if ($categoryId !== null && ! isset($this->categoryIds[$categoryId])) {
                $this->warnOnce('Kategori tagihan rutin tidak ditemukan, category_id dikosongkan: '.$categoryId);
                $categoryId = null;
            }

            DB::table('recurring_transactions')->updateOrInsert(
                ['id' => $id],
                [
                    'user_id' => $userId,
                    'category_id' => $categoryId,
                    'amount' => $this->normalizeMoney($row['amount'] ?? 0),
                    'note' => $row['note'] ?? null,
                    'billing_date' => max(1, min(31, (int) ($row['billing_date'] ?? 1))),
                    'payment_method' => $row['payment_method'] ?? 'transfer',
                    'is_active' => array_key_exists('is_active', $row) && $row['is_active'] !== null
                        ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN)
                        : true,
                    'last_processed_at' => $row['last_processed_at'] ?? null,
                    'created_at' => $this->normalizeDate($row['created_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                    'updated_at' => $this->normalizeDate($row['updated_at'] ?? null) ?? now()->format('Y-m-d H:i:s'),
                ],
            );

            $this->stats['recurring_transactions']++;
        }
    }

    private function mapUser(?string $supabaseUserId): ?int
    {
        if (! $supabaseUserId) {
            return null;
        }

        if (isset($this->userMap[$supabaseUserId])) {
            return $this->userMap[$supabaseUserId];
        }

        $user = DB::table('users')->where('supabase_id', $supabaseUserId)->first();

        if (! $user) {
            return null;
        }

        return $this->userMap[$supabaseUserId] = (int) $user->id;
    }

    private function extractGoogleId(array $user): ?string
    {
        $identities = $user['identities'] ?? [];
        if (is_string($identities)) {
            $identities = json_decode($identities, true) ?: [];
        }

        foreach ($identities as $identity) {
            if (($identity['provider'] ?? null) === 'google') {
                return $identity['provider_id']
                    ?? $identity['id']
                    ?? $identity['identity_data']['sub']
                    ?? null;
            }
        }

        $appMeta = $user['app_metadata'] ?? [];
        if (is_string($appMeta)) {
            $appMeta = json_decode($appMeta, true) ?: [];
        }

        if (($appMeta['provider'] ?? null) === 'google') {
            return $appMeta['provider_id'] ?? null;
        }

        return null;
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->key)
            ->withHeaders([
                'apikey' => $this->key,
                'Accept' => 'application/json',
            ])
            ->timeout(120);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchAuthUsers(): array
    {
        $users = [];
        $page = 1;
        $perPage = 1000;

        do {
            $batch = $this->getJson('/auth/v1/admin/users', [
                'page' => $page,
                'per_page' => $perPage,
            ]);

            $batch = array_is_list($batch) ? $batch : ($batch['users'] ?? []);
            $users = array_merge($users, $batch);
            $page++;
        } while (count($batch) === $perPage);

        return $users;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchTable(string $table): array
    {
        $rows = [];
        $limit = 1000;
        $offset = 0;

        do {
            $batch = $this->getJson('/rest/v1/'.$table, [
                'select' => '*',
                'order' => 'id.asc',
                'limit' => $limit,
                'offset' => $offset,
            ]);

            if (! is_array($batch) || ! array_is_list($batch)) {
                throw new RuntimeException("Respons tidak valid dari tabel Supabase '{$table}'.");
            }

            $rows = array_merge($rows, $batch);
            $offset += $limit;
        } while (count($batch) === $limit);

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    private function getJson(string $path, array $query = []): array
    {
        $response = $this->client()->get($this->url.$path, $query);

        if (! $response->successful()) {
            throw new RuntimeException("Supabase {$path} gagal ({$response->status()}): ".substr($response->body(), 0, 300));
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException("Respons Supabase {$path} bukan JSON.");
        }

        return $json;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
    }

    private function normalizeDateOnly(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toDateString();
    }

    private function normalizeMoney(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function warnOnce(string $message): void
    {
        $this->warnings[] = $message;
    }
}
