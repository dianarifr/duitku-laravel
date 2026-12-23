<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_tampil(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google');
    }

    public function test_semua_halaman_aplikasi_tampil_setelah_login(): void
    {
        $user = User::create([
            'name' => 'Pengguna Test',
            'email' => 'test@example.com',
            'password' => null,
        ]);

        $this->actingAs($user);

        foreach ([
            'dashboard' => 'Saldo keseluruhan',
            'laporan' => 'Laporan',
            'kategori' => 'Pengaturan',
            'statistik' => 'Analisis keuangan',
            'transaksi.baru' => 'Catat',
            'mutasi.baru' => 'Mutasi saldo',
        ] as $route => $text) {
            $this->get(route($route))->assertOk()->assertSee($text);
        }
    }
}
