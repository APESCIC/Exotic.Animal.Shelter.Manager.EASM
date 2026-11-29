<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use App\Models\User;
use App\Support\BreedGuidance;
use Database\Seeders\LookupCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreedSpeciesFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_royal_python_shows_python_morphs_and_generics_only(): void
    {
        $this->seed(LookupCsvSeeder::class);

        $options = BreedGuidance::optionsForSpecies('Royal python (ball python)');
        $names = $options->pluck('name')->all();

        $this->assertContains('Pinstripe', $names);
        $this->assertTrue(
            $options->contains(fn (LookupValue $value): bool => $value->applies_to_species_value_id === null),
            'Generic any-species breeds should appear',
        );

        $cornOptions = BreedGuidance::optionsForSpecies('Corn snake')->pluck('name')->all();
        $this->assertNotContains('Pinstripe', $cornOptions);
    }

    public function test_changing_species_rejects_unfit_breed(): void
    {
        $this->seed(LookupCsvSeeder::class);
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create([
            'species' => 'Royal python (ball python)',
            'breed_type' => 'Pinstripe',
        ]);

        $this->actingAs($staff)
            ->put(route('animals.update', $animal), [
                'name' => $animal->name,
                'species_pick' => 'Corn snake',
                'breed_type' => 'Pinstripe',
                'sex' => $animal->sex->value,
            ])
            ->assertSessionHasErrors('breed_type');
    }

    public function test_create_form_includes_breed_catalog_json(): void
    {
        $this->seed(LookupCsvSeeder::class);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('animals.create'))
            ->assertOk()
            ->assertSee('id="breed-catalog"', false)
            ->assertSee('data-breed-picker', false);
    }
}
