<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\MainMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MainMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_volunteer_does_not_see_admin_or_reports(): void
    {
        $user = User::factory()->volunteer()->create();
        $keys = collect(app(MainMenu::class)->sections($user))->pluck('key')->all();

        $this->assertContains('animals', $keys);
        $this->assertContains('people', $keys);
        $this->assertNotContains('admin', $keys);
        $this->assertNotContains('reports', $keys);
    }

    public function test_admin_sees_admin_section_with_settings(): void
    {
        $user = User::factory()->admin()->create();
        $sections = app(MainMenu::class)->sections($user);
        $admin = collect($sections)->firstWhere('key', 'admin');

        $this->assertNotNull($admin);
        $routes = collect($admin['columns'] ?? [])
            ->flatMap(fn (array $col) => $col['items'])
            ->pluck('route')
            ->all();

        $this->assertContains('admin.settings.edit', $routes);
        $this->assertContains('finance.index', $routes);
    }
}
