<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\QuickLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_see_the_default_set(): void
    {
        $user = User::factory()->staff()->create(['quick_links' => null]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-quick-links', false)
            ->assertSee(route('animals.index'), false)
            ->assertSee(route('diary.index'), false)
            ->assertSee(route('quick-links.edit'), false);

        $this->assertSame(
            QuickLinks::DEFAULTS,
            collect(app(QuickLinks::class)->forUser($user))->pluck('route')->all()
        );
    }

    public function test_user_can_add_and_remove_links_and_they_persist(): void
    {
        $user = User::factory()->admin()->create(['quick_links' => null]);

        $this->actingAs($user)
            ->put(route('quick-links.update'), [
                'routes' => ['animals.shelter', 'compliance.cites.index'],
            ])
            ->assertRedirect(route('quick-links.edit'));

        $user->refresh();
        $this->assertSame(['animals.shelter', 'compliance.cites.index'], $user->quick_links);

        $html = $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('animals.shelter'), false)
            ->assertSee(route('compliance.cites.index'), false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/data-quick-links[\s\S]*'.preg_quote(route('animals.shelter'), '/').'/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/data-quick-links[\s\S]*'.preg_quote(route('diary.index'), '/').'[\s\S]*quick-link-edit/',
            $html
        );
    }

    public function test_disallowed_routes_are_dropped(): void
    {
        $user = User::factory()->volunteer()->create();

        $this->actingAs($user)
            ->put(route('quick-links.update'), [
                'routes' => ['admin.settings.edit', 'animals.index'],
            ])
            ->assertRedirect(route('quick-links.edit'));

        $user->refresh();
        $this->assertSame(['animals.index'], $user->quick_links);
    }
}
