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
use RuntimeException;
use Tests\TestCase;

class CloudronFirstAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_herd_local_install_still_creates_local_admin(): void
    {
        $envPath = storage_path('framework/testing/first-admin-'.uniqid('', true).'.env');
        $installedPath = storage_path('framework/testing/installed-first-'.uniqid('', true));
        copy(base_path('.env.example'), $envPath);

        config([
            'easm.installed' => false,
            'easm.env_path' => $envPath,
            'easm.installed_path' => $installedPath,
            'easm.oidc.enabled' => false,
        ]);

        $this->postJson(route('install.database'), [
            'db_host' => '127.0.0.1',
            'db_port' => '3306',
            'db_database' => 'easm_shelter',
            'db_username' => 'easm_user',
            'db_password' => 'easm_secret',
        ])->assertOk();

        $this->postJson(route('install.details'), [
            'organisation' => 'APES CIC Rescue',
            'timezone' => 'Europe/London',
            'oidc_enabled' => false,
            'admin_name' => 'Shelter Admin',
            'admin_email' => 'admin@example.org',
            'admin_password' => 'a-secure-password',
            'admin_password_confirmation' => 'a-secure-password',
        ])->assertOk();

        do {
            $migrate = $this->postJson(route('install.migrate'));
            $migrate->assertOk();
        } while (! $migrate->json('done'));

        $this->postJson(route('install.finish'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $admin = User::query()->where('email', 'admin@example.org')->first();
        $this->assertNotNull($admin);
        $this->assertSame(UserRole::Admin, $admin->role);

        @unlink($envPath);
        @unlink($installedPath);
    }

    public function test_first_admin_matches_email_and_refuses_others(): void
    {
        $provisioner = app(OidcUserProvisioner::class);
        $socialite = (new SocialiteUser)->map([
            'id' => 'sub-admin',
            'email' => 'admin@example.org',
            'name' => 'Admin',
        ])->setRaw(['sub' => 'sub-admin', 'email' => 'admin@example.org']);

        $admin = $provisioner->resolveFirstAdmin($socialite, ['sub' => 'sub-admin', 'email' => 'admin@example.org'], [
            'email' => 'admin@example.org',
            'sub' => '',
            'group' => '',
        ]);

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame('sub-admin', $admin->oidc_sub);

        $other = (new SocialiteUser)->map([
            'id' => 'sub-other',
            'email' => 'other@example.org',
            'name' => 'Other',
        ])->setRaw(['sub' => 'sub-other', 'email' => 'other@example.org']);

        $this->expectException(RuntimeException::class);
        $provisioner->resolveFirstAdmin($other, ['sub' => 'sub-other', 'email' => 'other@example.org'], [
            'email' => 'admin@example.org',
            'sub' => '',
            'group' => '',
        ]);
    }

    public function test_first_admin_falls_back_to_email_when_groups_missing(): void
    {
        $provisioner = app(OidcUserProvisioner::class);
        $socialite = (new SocialiteUser)->map([
            'id' => 'sub-2',
            'email' => 'admin@example.org',
            'name' => 'Admin',
        ])->setRaw(['sub' => 'sub-2', 'email' => 'admin@example.org']);

        $admin = $provisioner->resolveFirstAdmin($socialite, ['sub' => 'sub-2', 'email' => 'admin@example.org'], [
            'email' => 'admin@example.org',
            'sub' => '',
            'group' => 'admins',
        ]);

        $this->assertSame(UserRole::Admin, $admin->role);
    }

    public function test_callback_creates_first_admin_from_install_session(): void
    {
        config([
            'app.env' => 'production',
            'easm.oidc.enabled' => true,
            'easm.oidc.discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'easm.oidc.client_id' => 'id',
            'easm.oidc.client_secret' => 'secret',
        ]);

        $this->withSession([
            'install.details' => [
                'organisation' => 'APES',
                'timezone' => 'Europe/London',
                'oidc_enabled' => true,
                'oidc_pending_first_admin' => true,
                'oidc_admin_email' => 'admin@example.org',
                'oidc_admin_sub' => '',
                'oidc_admin_group' => '',
                'oidc_discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
                'oidc_client_id' => 'id',
                'oidc_client_secret' => 'secret',
            ],
        ]);

        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'sub-install',
            'email' => 'admin@example.org',
            'name' => 'Install Admin',
        ])->setRaw([
            'sub' => 'sub-install',
            'email' => 'admin@example.org',
            'name' => 'Install Admin',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);
        $provider->shouldReceive('scopes')->andReturnSelf();
        Socialite::shouldReceive('buildProvider')->andReturn($provider);

        $this->get(route('auth.cloudron.callback'))
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'admin@example.org')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('sub-install', $user->oidc_sub);
        $this->assertFalse((bool) session('install.details.oidc_pending_first_admin'));
    }
}
