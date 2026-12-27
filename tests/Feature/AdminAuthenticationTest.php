<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_visiting_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_public_registration_route_is_not_exposed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_seeded_admin_can_login_and_view_dashboard_with_security_headers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post(route('login.store'), [
            'email' => config('kantor.admin.email'),
            'password' => config('kantor.admin.password'),
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $dashboard->assertHeader('X-Content-Type-Options', 'nosniff');
        $dashboard->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $dashboard->assertSee('Bos Alwi');
        $dashboard->assertSee('Akun Pro 1');
        $dashboard->assertSee('Iyan');
        $dashboard->assertSee('Winda');
        $dashboard->assertSee('Alif');
        $dashboard->assertSee('Iwar');
        $dashboard->assertSee('Adi');
        $dashboard->assertSee('Ikram');
    }

    public function test_non_admin_user_cannot_login_or_access_dashboard(): void
    {
        $nonAdmin = User::factory()->create([
            'password' => 'SecretPassword123!',
            'is_admin' => false,
        ]);

        $loginResponse = $this->post(route('login.store'), [
            'email' => $nonAdmin->email,
            'password' => 'SecretPassword123!',
        ]);

        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($nonAdmin)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $email = (string) config('kantor.admin.email');
        RateLimiter::clear(strtolower($email).'|127.0.0.1');

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $lockedResponse = $this->post(route('login.store'), [
            'email' => $email,
            'password' => config('kantor.admin.password'),
        ]);

        $lockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_authenticated_admin_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_public_commercial_landing_page_renders_with_original_style_names(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Tanpa VPS &amp; Tanpa API Key', false);
        $response->assertSee('Gemini Plus');
        $response->assertSee('Rp49.000');
        $response->assertDontSee('Rp99.000');
        $response->assertDontSee('Rp149.000');
        $response->assertDontSee('Rp249.000');
        $response->assertSee('Video Tutorial Setup');
        $response->assertSee('Modul Panduan PDF');

        $allLabels = collect(\App\Support\Floor2ContentCatalog::stylesByType())
            ->flatMap(fn (array $styles): array => array_column($styles, 'label'))
            ->implode("\n");

        foreach (['Pelita —', 'Ulik —', 'Ketik —', 'Babad —', 'Tajuk —', 'Paperworld —', 'Voxelverse —', 'Panelverse —', 'Storybook —'] as $overlap) {
            $this->assertStringNotContainsString($overlap, $allLabels);
        }
    }
}
