<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BodyCoveringTest extends TestCase
{
    use RefreshDatabase;

    public function test_body_covering_on_animal_record(): void
    {
        $this->seed(LookupSeeder::class);
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['body_covering' => 'Scales']);

        $this->actingAs($staff)
            ->get(route('animals.show', $animal))
            ->assertOk()
            ->assertSee('Scales', false);
    }
}
