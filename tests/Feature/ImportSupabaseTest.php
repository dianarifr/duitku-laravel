<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportSupabaseTest extends TestCase
{
    use RefreshDatabase;

    private function fakeSupabase(): void
    {
        config([
            'services.supabase.url' => 'https://example.supabase.co',
            'services.supabase.service_role_key' => 'service-role-test',
        ]);

        Http::fake([
            '*/auth/v1/admin/users*' => Http::sequence()
                ->push([
                    'users' => [[
                        'id' => '11111111-1111-1111-1111-111111111111',
                        'email' => 'budi@example.com',
                        'created_at' => '2025-01-02T03:04:05Z',
                        'email_confirmed_at' => '2025-01-02T03:04:06Z',
                        'user_metadata' => ['full_name' => 'Budi', 'avatar_url' => 'https://img.test/budi.png'],
                        'identities' => [[
                            'provider' => 'google',
                            'provider_id' => 'google-sub-123',
                        ]],
                    ]],
                ])
                ->push(['users' => []]),
            '*/rest/v1/profiles*' => Http::response([[
                'id' => '11111111-1111-1111-1111-111111111111',
                'payday' => 25,
                'created_at' => '2025-01-02T03:04:05Z',
                'updated_at' => '2025-01-02T03:04:05Z',
            ]]),
            '*/rest/v1/category*' => Http::response([[
                'id' => '22222222-2222-2222-2222-222222222222',
                'user_id' => '11111111-1111-1111-1111-111111111111',
                'name' => 'Makan',
                'type' => 'pengeluaran',
                'icon' => '🍔',
                'color' => '#3B82F6',
                'budget' => 1500000,
                'created_at' => '2025-01-02T03:04:05Z',
                'updated_at' => '2025-01-02T03:04:05Z',
                'deleted_at' => null,
            ], [
                'id' => '22222222-2222-2222-2222-222222222223',
                'user_id' => '11111111-1111-1111-1111-111111111111',
                'name' => 'Lama',
                'type' => 'pengeluaran',
                'icon' => '🍔',
                'color' => '#000000',
                'budget' => 0,
                'created_at' => '2025-01-02T03:04:05Z',
                'updated_at' => '2025-01-02T03:04:05Z',
                'deleted_at' => '2025-01-03T00:00:00Z',
            ]]),
            '*/rest/v1/transaction*' => Http::response([[
                'id' => '33333333-3333-3333-3333-333333333333',
                'user_id' => '11111111-1111-1111-1111-111111111111',
                'category_id' => '22222222-2222-2222-2222-222222222222',
                'amount' => 25000,
                'note' => 'Makan siang',
                'date' => '2025-01-05',
                'type' => 'pengeluaran',
                'payment_method' => 'cash',
                'related_id' => null,
                'created_at' => '2025-01-05T04:00:00Z',
                'updated_at' => '2025-01-05T04:00:00Z',
                'deleted_at' => null,
            ]]),
            '*/rest/v1/recurring_transactions*' => Http::response([[
                'id' => '44444444-4444-4444-4444-444444444444',
                'user_id' => '11111111-1111-1111-1111-111111111111',
                'category_id' => '22222222-2222-2222-2222-222222222222',
                'amount' => 50000,
                'note' => 'Internet',
                'billing_date' => 10,
                'payment_method' => 'transfer',
                'is_active' => true,
                'last_processed_at' => '2025-01',
                'created_at' => '2025-01-02T03:04:05Z',
                'updated_at' => '2025-01-02T03:04:05Z',
            ]]),
        ]);
    }

    public function test_impor_semua_data_dari_supabase(): void
    {
        $this->fakeSupabase();

        $this->artisan('duitku:import-supabase')->assertSuccessful();

        $user = DB::table('users')->where('supabase_id', '11111111-1111-1111-1111-111111111111')->first();
        $this->assertNotNull($user);
        $this->assertSame('budi@example.com', $user->email);
        $this->assertSame('Budi', $user->name);
        $this->assertSame('google-sub-123', $user->google_id);
        $this->assertSame('https://img.test/budi.png', $user->avatar);
        $this->assertNull($user->password);

        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'payday' => 25]);
        $this->assertDatabaseHas('categories', ['id' => '22222222-2222-2222-2222-222222222222', 'user_id' => $user->id]);
        $this->assertNotNull(DB::table('categories')->where('id', '22222222-2222-2222-2222-222222222223')->value('deleted_at'));
        $this->assertDatabaseHas('transactions', [
            'id' => '33333333-3333-3333-3333-333333333333',
            'user_id' => $user->id,
            'category_id' => '22222222-2222-2222-2222-222222222222',
            'type' => 'pengeluaran',
        ]);
        $this->assertDatabaseHas('recurring_transactions', [
            'id' => '44444444-4444-4444-4444-444444444444',
            'user_id' => $user->id,
            'billing_date' => 10,
            'is_active' => true,
            'last_processed_at' => '2025-01',
        ]);
    }

    public function test_impor_bisa_diulang_tanpa_duplikat(): void
    {
        $this->fakeSupabase();

        $this->artisan('duitku:import-supabase')->assertSuccessful();
        $this->artisan('duitku:import-supabase')->assertSuccessful();

        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('profiles')->count());
        $this->assertSame(2, DB::table('categories')->count());
        $this->assertSame(1, DB::table('transactions')->count());
        $this->assertSame(1, DB::table('recurring_transactions')->count());
    }

    public function test_dry_run_tidak_menyimpan_data(): void
    {
        $this->fakeSupabase();

        $this->artisan('duitku:import-supabase', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('categories')->count());
        $this->assertSame(0, DB::table('transactions')->count());
    }
}
