<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirect_ke_google_tidak_jalan_tanpa_kredensial(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_callback_membuat_user_baru_dan_profile_lalu_login(): void
    {
        $googleUser = new GoogleUser;
        $googleUser->id = 'google-sub-999';
        $googleUser->name = 'Siti Aminah';
        $googleUser->email = 'siti@example.com';
        $googleUser->avatar = 'https://img.test/siti.png';

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::where('email', 'siti@example.com')->firstOrFail();
        $this->assertSame('google-sub-999', $user->google_id);
        $this->assertSame('Siti Aminah', $user->name);
        $this->assertSame('https://img.test/siti.png', $user->avatar);
        $this->assertNull($user->password);
        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'payday' => 1]);
    }

    public function test_callback_menautkan_akun_lama_berdasarkan_email(): void
    {
        $existing = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);

        $googleUser = new GoogleUser;
        $googleUser->id = 'google-sub-budi';
        $googleUser->name = 'Budi Santoso';
        $googleUser->email = 'budi@example.com';
        $googleUser->avatar = 'https://img.test/budi.png';

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertSame(1, DB::table('users')->count());
        $existing->refresh();
        $this->assertSame('google-sub-budi', $existing->google_id);
        $this->assertSame('Budi Santoso', $existing->name);
    }

    public function test_logout_menghapus_sesi(): void
    {
        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
