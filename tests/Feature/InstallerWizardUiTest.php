<?php

namespace Tests\Feature;

use App\Install\CloudronDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerWizardUiTest extends TestCase
{
    use RefreshDatabase;

    private string $envPath;

    private string $installedPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = storage_path('framework/testing/install-ui-'.uniqid('', true).'.env');
        $this->installedPath = storage_path('framework/testing/installed-ui-'.uniqid('', true));
        copy(base_path('.env.example'), $this->envPath);

        config([
            'easm.installed' => false,
            'easm.env_path' => $this->envPath,
            'easm.installed_path' => $this->installedPath,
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

    public function test_host_check_step_exposes_grouped_controls(): void
    {
        $html = $this->get(route('install.show'))->assertOk()->getContent();

        $this->assertStringContainsString('id="btn-requirements-rerun"', $html);
        $this->assertStringContainsString('Run the checks again', $html);
        $this->assertStringContainsString('id="requirements-summary"', $html);
        $this->assertStringContainsString('PHP and extensions', file_get_contents(public_path('js/installer.js')));
        $this->assertStringContainsString('Folders and server', file_get_contents(public_path('js/installer.js')));
        $this->assertStringContainsString('statusWord', file_get_contents(public_path('js/installer.js')));
    }

    public function test_database_step_exposes_choice_cards_and_show_password(): void
    {
        config(['easm.cloudron_database' => [
            'host' => 'mysql.cloudron',
            'port' => '3306',
            'database' => 'cloudron_db',
            'username' => 'cloudron_user',
            'password' => 'cloudron_secret',
        ]]);

        $this->assertTrue(app(CloudronDatabase::class)->available());

        $html = $this->get(route('install.show'))->assertOk()->getContent();

        $this->assertStringContainsString('Use the Cloudron database (recommended)', $html);
        $this->assertStringContainsString('Use a different database', $html);
        $this->assertStringContainsString('id="btn-db-show-password"', $html);
        $this->assertStringContainsString('id="database-callout"', $html);
        $this->assertStringContainsString('Could not connect', file_get_contents(public_path('js/installer.js')));
    }

    public function test_shelter_step_is_separate_with_london_default(): void
    {
        $html = $this->get(route('install.show'))->assertOk()->getContent();

        $this->assertStringContainsString('data-panel="shelter"', $html);
        $this->assertStringContainsString('Shelter name', $html);
        $this->assertStringContainsString('Dates in EASM show as dd/mm/yyyy', $html);
        $this->assertMatchesRegularExpression('/option value="Europe\/London"[^>]*selected/', $html);
        $this->assertStringContainsString('id="organisation-error"', $html);
    }

    public function test_signin_step_hides_cloudron_on_non_cloudron_hosts(): void
    {
        config(['easm.cloudron_database' => null]);

        $html = $this->get(route('install.show'))->assertOk()->getContent();

        $this->assertStringContainsString('data-panel="signin"', $html);
        $this->assertStringContainsString('id="local-admin-fieldset"', $html);
        $this->assertStringNotContainsString('Use Cloudron sign-in', $html);
        $this->assertStringContainsString('id="admin-password-strength"', $html);
        $this->assertStringNotContainsString('oidc_admin_sub', $html);
        $this->assertStringNotContainsString('oidc_admin_group', $html);
    }

    public function test_signin_step_shows_four_cloudron_parts_when_available(): void
    {
        config([
            'easm.cloudron_database' => [
                'host' => 'mysql.cloudron',
                'port' => '3306',
                'database' => 'cloudron_db',
                'username' => 'cloudron_user',
                'password' => 'cloudron_secret',
            ],
            'app.url' => 'https://easm.example.test',
        ]);

        $html = $this->get(route('install.show'))->assertOk()->getContent();

        $this->assertStringContainsString('Use Cloudron sign-in', $html);
        $this->assertStringContainsString('1. Connect to Cloudron', $html);
        $this->assertStringContainsString('2. Add EASM to Cloudron', $html);
        $this->assertStringContainsString('3. Paste client ID and secret', $html);
        $this->assertStringContainsString('4. Choose the first administrator', $html);
        $this->assertStringContainsString('id="btn-oidc-show-secret"', $html);
        $this->assertStringContainsString('/auth/cloudron/callback', $html);
    }

    public function test_review_step_summarises_sections_without_secret_values(): void
    {
        $html = $this->get(route('install.show'))->assertOk()->getContent();
        $js = file_get_contents(public_path('js/installer.js'));

        $this->assertStringContainsString('data-panel="review"', $html);
        $this->assertStringContainsString('Install EASM', $html);
        $this->assertStringContainsString('data-review-change="requirements"', $html);
        $this->assertStringContainsString('data-review-change="database"', $html);
        $this->assertStringContainsString('data-review-change="shelter"', $html);
        $this->assertStringContainsString('data-review-change="signin"', $html);
        $this->assertStringContainsString('Saved, hidden', $js);
        $this->assertStringNotContainsString('cloudron_secret', $html);
    }

    public function test_install_progress_and_success_screens_are_present(): void
    {
        $html = $this->get(route('install.show'))->assertOk()->getContent();
        $js = file_get_contents(public_path('js/installer.js'));

        $this->assertStringContainsString('data-panel="install"', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('id="btn-install-retry"', $html);
        $this->assertStringContainsString('Try again', $html);
        $this->assertStringContainsString('id="install-success"', $html);
        $this->assertStringContainsString('keep the admin recovery token', $html);
        $this->assertStringContainsString('en-GB', $js);
        $this->assertStringNotContainsString('recovery.token', $html);
    }
}
