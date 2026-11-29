<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LookupCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpeciesEverywhereTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_staff_forms_offer_species_list_with_other(): void
    {
        $this->seed(LookupCsvSeeder::class);
        $staff = User::factory()->staff()->create();

        foreach ([
            route('waiting-list.create'),
            route('lost-found.create'),
            route('animal-control.create'),
            route('compliance.dwa.create'),
        ] as $url) {
            $this->actingAs($staff)
                ->get($url)
                ->assertOk()
                ->assertSee('data-species-picker', false)
                ->assertSee('Other (type in)', false)
                ->assertSee('Royal python (ball python)', false);
        }
    }
}
