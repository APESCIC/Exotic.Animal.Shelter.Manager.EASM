<?php

namespace Tests\Feature;

use App\Install\CloudronDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstallOidcOptionTest extends TestCase
{
    use RefreshDatabase;

    private string $envPath;

    private string $installedPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = storage_path('framework/testing/install-oidc-'.uniqid('', true).'.env');
        $this->installedPath = storage_path('framework/testing/installed-oidc-'.uniqid('', true));
        copy(base_path('.env.example'), $this->envPath);

        config([
            'easm.installed' => false,
            'easm.env_path' => $this->envPath,
            'easm.installed_path' => $this->installedPath,
            'easm.cloudron_database.host' => 'mysql.cloudron',
            'app.url' => 'https://easm.example.test',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([$this->envPath, $this->installedPath] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_installer_shows_oidc_option_when_cloudron_database_is_available(): void
    {
        $this->assertTrue(app(CloudronDatabase::class)->available());

        $this->get(route('install.show'))
            ->assertOk()
            ->assertSee('Enable Cloudron OIDC sign-in', false)
            ->assertSee('/auth/cloudron/callback', false)
            ->assertSee('First admin email', false)
            ->assertDontSee('First admin Cloudron subject (sub)', false)
            ->assertDontSee('First admin group', false)
            ->assertDontSee('oidc_admin_sub', false)
            ->assertDontSee('oidc_admin_group', false);
    }

    public function test_details_with_oidc_requires_first_admin_email(): void
    {
        Http::fake([
            'https://my.example.test/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://my.example.test',
                'authorization_endpoint' => 'https://my.example.test/oauth/authorize',
                'token_endpoint' => 'https://my.example.test/oauth/token',
                'jwks_uri' => 'https://my.example.test/oauth/jwks',
            ]),
        ]);

        $this->postJson(route('install.database'), [
            'db_source' => 'cloudron',
        ])->assertOk();

        $this->postJson(route('install.details'), [
            'organisation' => 'APES CIC Rescue',
            'timezone' => 'Europe/London',
            'oidc_enabled' => true,
            'oidc_discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'oidc_client_id' => 'client-id',
            'oidc_client_secret' => 'client-secret',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['oidc_admin_email']);
    }

    public function test_discovery_endpoint_validates_document(): void
    {
        Http::fake([
            'https://my.example.test/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://my.example.test',
                'authorization_endpoint' => 'https://my.example.test/oauth/authorize',
                'token_endpoint' => 'https://my.example.test/oauth/token',
                'jwks_uri' => 'https://my.example.test/oauth/jwks',
            ]),
        ]);

        $this->postJson(route('install.oidc-discovery'), [
            'discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('issuer', 'https://my.example.test');
    }

    public function test_details_with_oidc_stores_settings_and_skips_local_admin_password(): void
    {
        Http::fake([
            'https://my.example.test/.well-known/openid-configuration' => Http::response([
                'issuer' => 'https://my.example.test',
                'authorization_endpoint' => 'https://my.example.test/oauth/authorize',
                'token_endpoint' => 'https://my.example.test/oauth/token',
                'jwks_uri' => 'https://my.example.test/oauth/jwks',
            ]),
        ]);

        $this->postJson(route('install.database'), [
            'db_source' => 'cloudron',
        ])->assertOk();

        $this->postJson(route('install.details'), [
            'organisation' => 'APES CIC Rescue',
            'timezone' => 'Europe/London',
            'oidc_enabled' => true,
            'oidc_discovery_url' => 'https://my.example.test/.well-known/openid-configuration',
            'oidc_client_id' => 'client-id',
            'oidc_client_secret' => 'client-secret',
            'oidc_admin_email' => 'admin@example.org',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertTrue(session('install.details.oidc_enabled'));
        $this->assertTrue(session('install.details.oidc_pending_first_admin'));
        $this->assertSame('client-id', session('install.details.oidc_client_id'));
    }

    public function test_oidc_off_keeps_local_admin_step(): void
    {
        $this->postJson(route('install.details'), [
            'organisation' => 'APES CIC Rescue',
            'timezone' => 'Europe/London',
            'oidc_enabled' => false,
            'admin_name' => 'Shelter Admin',
            'admin_email' => 'admin@example.org',
            'admin_password' => 'a-secure-password',
            'admin_password_confirmation' => 'a-secure-password',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertFalse((bool) session('install.details.oidc_enabled'));
        $this->assertSame('admin@example.org', session('install.details.admin_email'));
    }
}
