<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpeciesLookupTest extends TestCase
{
    use RefreshDatabase;

    private function seedSpeciesFixtures(): void
    {
        $this->seed(LookupSeeder::class);
        $list = LookupList::key('species');
        $this->assertNotNull($list);

        $python = $list->values()->create([
            'name' => 'Royal python (ball python)',
            'sort_order' => 10,
            'active' => true,
        ]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $python->id,
            'scientific_name' => 'Python regius',
            'taxonomic_group' => 'Reptile - Snake',
            'cites_appendix' => 'II',
            'dwa_listed' => 'no',
            'gb_wtr_annex' => 'B',
            'checked_on' => '2026-11-23',
        ]);

        $wolf = $list->values()->create([
            'name' => 'Grey wolf',
            'sort_order' => 20,
            'active' => true,
        ]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $wolf->id,
            'scientific_name' => 'Canis lupus',
            'taxonomic_group' => 'Mammal - Canid',
            'cites_appendix' => 'II; I for populations of BT, IN, NP, PK',
            'dwa_listed' => 'yes',
            'gb_wtr_annex' => 'A; B only for Spanish populations',
            'checked_on' => '2026-11-23',
        ]);
    }

    public function test_create_form_lists_species_and_filters_by_partial_name(): void
    {
        $this->seedSpeciesFixtures();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('animals.create'))
            ->assertOk()
            ->assertSee('Royal python (ball python)', false)
            ->assertSee('Other (type in)', false)
            ->assertSee('id="species_filter"', false);
    }

    public function test_other_type_in_saves_typed_species(): void
    {
        $this->seedSpeciesFixtures();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('animals.store'), [
                'name' => 'Oddity',
                'species_pick' => '__other__',
                'species_other' => 'Mystery lizard',
                'sex' => 'unknown',
            ])
            ->assertRedirect();

        $animal = Animal::query()->where('name', 'Oddity')->first();
        $this->assertNotNull($animal);
        $this->assertSame('Mystery lizard', $animal->species);

        $this->actingAs($staff)
            ->get(route('animals.show', $animal))
            ->assertOk()
            ->assertSee('CITES:', false)
            ->assertSee('not checked', false);
    }

    public function test_retired_species_hidden_on_create_but_kept_on_edit(): void
    {
        $this->seedSpeciesFixtures();
        $list = LookupList::key('species');
        $retired = $list->values()->create([
            'name' => 'Legacy gecko',
            'sort_order' => 99,
            'active' => false,
        ]);

        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['species' => $retired->name]);

        $this->actingAs($staff)
            ->get(route('animals.create'))
            ->assertOk()
            ->assertDontSee('Legacy gecko', false);

        $this->actingAs($staff)
            ->get(route('animals.edit', $animal))
            ->assertOk()
            ->assertSee('Legacy gecko', false)
            ->assertSee('(retired)', false);
    }

    public function test_renaming_species_updates_animals(): void
    {
        $this->seedSpeciesFixtures();
        $admin = User::factory()->admin()->create();
        $list = LookupList::key('species');
        $value = $list->values()->where('name', 'Royal python (ball python)')->firstOrFail();
        $animal = Animal::factory()->create(['species' => $value->name]);

        $this->actingAs($admin)
            ->put(route('admin.lookups.values.update', [$list, $value]), [
                'name' => 'Ball python',
                'scientific_name' => 'Python regius',
                'cites_appendix' => 'II',
                'dwa_listed' => 'no',
                'gb_wtr_annex' => 'B',
                'checked_on' => '2026-11-23',
                'sort_order' => 10,
                'active' => '1',
            ])
            ->assertRedirect(route('admin.lookups.show', $list));

        $this->assertSame('Ball python', $animal->fresh()->species);
    }

    public function test_grey_wolf_shows_full_guidance_badges(): void
    {
        $this->seedSpeciesFixtures();
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['species' => 'Grey wolf']);

        $this->actingAs($staff)
            ->get(route('animals.show', $animal))
            ->assertOk()
            ->assertSee('II; I for populations of BT, IN, NP, PK', false)
            ->assertSee('A; B only for Spanish populations', false)
            ->assertSee('>yes<', false);
    }

    public function test_admin_can_add_species_with_attributes(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $list = LookupList::key('species');

        $this->actingAs($admin)
            ->post(route('admin.lookups.values.store', $list), [
                'name' => 'Corn snake',
                'scientific_name' => 'Pantherophis guttatus',
                'taxonomic_group' => 'Reptile - Snake',
                'cites_appendix' => 'none',
                'dwa_listed' => 'no',
                'gb_wtr_annex' => 'none',
                'checked_on' => '2026-11-23',
                'sort_order' => 5,
                'active' => '1',
            ])
            ->assertRedirect(route('admin.lookups.show', $list));

        $value = LookupValue::query()->where('name', 'Corn snake')->first();
        $this->assertNotNull($value);
        $this->assertSame('Pantherophis guttatus', $value->speciesAttribute?->scientific_name);
    }
}
