<?php

namespace Tests\Feature;

use App\Enums\AnimalTab;
use App\Models\Animal;
use App\Models\LookupList;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DietLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_diet_history_and_animal_filter(): void
    {
        $this->seed(LookupSeeder::class);
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['name' => 'Gecko']);
        $list = LookupList::key('diet');
        $this->assertNotNull($list);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.lookups.values.store', $list), [
                'name' => 'Crickets',
                'sort_order' => 5,
                'active' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('animals.diets.store', $animal), [
                'name' => 'Insects',
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('animals.diets.store', $animal), [
                'name' => 'Crickets',
                'started_on' => '2026-02-01',
            ])
            ->assertRedirect();

        $animal->load('diets');
        $this->assertCount(2, $animal->diets);
        $previous = $animal->diets->firstWhere('name', 'Insects');
        $this->assertNotNull($previous);
        $this->assertSame('2026-01-31', $previous->ended_on?->format('Y-m-d'));

        $this->actingAs($staff)
            ->get(route('animals.index', ['diet' => 'Crickets']))
            ->assertOk()
            ->assertSee('Gecko', false);
    }
}