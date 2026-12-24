<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_dan_aset_pwa_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['name']);
        $this->assertNotEmpty($manifest['short_name']);

        $this->assertNotEmpty($manifest['icons']);
        $purposes = [];
        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], $width.'x'.$height);
            $purposes[] = $icon['purpose'];
        }
        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);

        foreach (['sw.js', 'offline.html', 'favicon.ico', 'icons/apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertGreaterThan(0, filesize(public_path($file)));
        }

        [$appleWidth, $appleHeight] = getimagesize(public_path('icons/apple-touch-icon.png'));
        $this->assertSame([180, 180], [$appleWidth, $appleHeight]);
    }

    public function test_service_worker_membypass_request_sensitif(): void
    {
        $sw = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("'/livewire'", $sw);
        $this->assertStringContainsString("'/logout'", $sw);
        $this->assertStringContainsString("'/offline.html'", $sw);
        $this->assertStringContainsString("addEventListener('fetch'", $sw);
    }

    public function test_halaman_login_dan_aplikasi_memuat_manifest_pwa(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('/icons/apple-touch-icon.png', false)
            ->assertSee('name="mobile-web-app-capable"', false);

        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);
        $user->profile()->create(['payday' => 25]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('/icons/apple-touch-icon.png', false);
    }
}
