<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/admin', '/admin/locations', '/admin/devices'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_admin_can_sign_in_and_reach_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);

        $this->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->has('stats')
                ->where('auth.user.email', $user->email));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertStringStartsWith('Too many login attempts', session('errors')->first('email'));

        $this->assertGuest();
    }

    public function test_authenticated_admin_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_admin_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_admin_command_creates_account(): void
    {
        $this->artisan('atmos:admin', ['email' => 'ops@example.com', '--name' => 'Ops', '--password' => 'a-very-long-password'])
            ->assertSuccessful();

        $this->post('/admin/login', ['email' => 'ops@example.com', 'password' => 'a-very-long-password'])->assertRedirect('/admin');
    }

    public function test_admin_command_rejects_short_password(): void
    {
        $this->artisan('atmos:admin', ['email' => 'ops@example.com', '--name' => 'Ops', '--password' => 'short'])
            ->assertFailed();
    }
}
