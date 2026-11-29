<?php

namespace Tests\Feature;

use App\Auth\Oidc\OidcUserProvisioner;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class CloudronOidcLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_hides_cloudron_button_when_oidc_off(): void
    {
        config(['easm.oidc.enabled' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Sign in with Cloudron', false);
    }

    public function test_login_hides_cloudron_button_in_local_environment_even_if_enabled(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        config([
            'easm.oidc.enabled' => true,
            'easm.oidc.discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'easm.oidc.client_id' => 'id',
            'easm.oidc.client_secret' => 'secret',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Sign in with Cloudron', false);
    }

    public function test_callback_matches_by_sub_and_refuses_disabled_user(): void
    {
        config([
            'app.env' => 'production',
            'easm.oidc.enabled' => true,
            'easm.oidc.discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'easm.oidc.client_id' => 'id',
            'easm.oidc.client_secret' => 'secret',
        ]);

        $user = User::factory()->staff()->disabled()->create([
            'email' => 'staff@example.org',
            'oidc_sub' => 'sub-1',
        ]);

        $this->mockSocialiteUser('sub-1', 'staff@example.org', 'Staff');

        $this->get(route('auth.cloudron.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->isDisabled());
    }

    public function test_callback_provisions_readonly_when_no_group_map(): void
    {
        config([
            'app.env' => 'production',
            'easm.oidc.enabled' => true,
            'easm.oidc.discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'easm.oidc.client_id' => 'id',
            'easm.oidc.client_secret' => 'secret',
            'easm.oidc.group_role_map' => null,
        ]);

        $this->mockSocialiteUser('sub-new', 'new@example.org', 'New User', ['groups' => ['volunteers']]);

        $this->get(route('auth.cloudron.callback'))
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $created = User::query()->where('email', 'new@example.org')->first();
        $this->assertNotNull($created);
        $this->assertSame('sub-new', $created->oidc_sub);
        $this->assertSame(UserRole::Readonly, $created->role);
        $this->assertNull($created->password);
    }

    public function test_group_map_assigns_staff_role(): void
    {
        $provisioner = app(OidcUserProvisioner::class);
        config(['easm.oidc.group_role_map' => json_encode(['shelter-staff' => 'staff'])]);

        $role = $provisioner->roleFromGroups(['groups' => ['shelter-staff']]);
        $this->assertSame(UserRole::Staff, $role);
    }

    public function test_redirect_shows_clear_error_when_oidc_off(): void
    {
        config(['easm.oidc.enabled' => false, 'app.env' => 'production']);

        $this->get(route('auth.cloudron.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function mockSocialiteUser(string $sub, string $email, string $name, array $raw = []): void
    {
        $socialiteUser = (new SocialiteUser)->map([
            'id' => $sub,
            'name' => $name,
            'email' => $email,
        ])->setRaw(array_merge([
            'sub' => $sub,
            'email' => $email,
            'name' => $name,
        ], $raw));

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);
        $provider->shouldReceive('scopes')->andReturnSelf();
        $provider->shouldReceive('redirect')->andReturn(redirect('https://my.example.test/oauth/authorize'));

        Socialite::shouldReceive('buildProvider')->andReturn($provider);
    }
}
