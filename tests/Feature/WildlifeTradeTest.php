<?php

namespace Tests\Feature;

use App\Enums\AnimalTab;
use App\Enums\Article10Scope;
use App\Enums\CitesAnnex;
use App\Enums\CitesCertificateType;
use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use App\Models\User;
use App\Services\CitesRegister;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WildlifeTradeTest extends TestCase
{
    use RefreshDatabase;

    private function seedGreyWolf(): void
    {
        $this->seed(LookupSeeder::class);
        $list = LookupList::key('species');
        $value = $list->values()->create(['name' => 'Grey wolf', 'sort_order' => 10, 'active' => true]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $value->id,
            'scientific_name' => 'Canis lupus',
            'cites_appendix' => 'II; I for populations',
            'dwa_listed' => 'yes',
            'gb_wtr_annex' => 'A',
            'checked_on' => '2026-11-23',
        ]);
    }

    private function seedBoa(): void
    {
        $this->seed(LookupSeeder::class);
        $list = LookupList::key('species');
        $value = $list->values()->create([
            'name' => 'Boa constrictor (common boa)',
            'sort_order' => 10,
            'active' => true,
        ]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $value->id,
            'scientific_name' => 'Boa constrictor',
            'cites_appendix' => 'II; I for B. c. occidentalis',
            'dwa_listed' => 'no',
            'gb_wtr_annex' => 'B; A for B. c. occidentalis',
            'checked_on' => '2026-11-23',
        ]);
    }

    public function test_species_choice_defaults_annex_on_create(): void
    {
        $this->seed(LookupSeeder::class);
        $list = LookupList::key('species');

        $python = $list->values()->create(['name' => 'Royal python (ball python)', 'sort_order' => 10, 'active' => true]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $python->id,
            'scientific_name' => 'Python regius',
            'gb_wtr_annex' => 'B',
            'checked_on' => '2026-11-23',
        ]);

        $this->seedGreyWolf();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('animals.store'), [
                'name' => 'Luna',
                'species_pick' => 'Grey wolf',
                'sex' => 'unknown',
            ])
            ->assertRedirect();

        $wolf = \App\Models\Animal::query()->where('name', 'Luna')->first();
        $this->assertNotNull($wolf);
        $this->assertSame(CitesAnnex::A, $wolf->cites_annex);

        $this->actingAs($staff)
            ->post(route('animals.store'), [
                'name' => 'Monty',
                'species_pick' => 'Royal python (ball python)',
                'sex' => 'unknown',
            ])
            ->assertRedirect();

        $royal = \App\Models\Animal::query()->where('name', 'Monty')->first();
        $this->assertNotNull($royal);
        $this->assertSame(CitesAnnex::B, $royal->cites_annex);
    }

    public function test_boa_without_subspecies_is_presumed_annex_a(): void
    {
        $this->seedBoa();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('animals.store'), [
                'name' => 'Bertie',
                'species_pick' => 'Boa constrictor (common boa)',
                'cites_annex' => CitesAnnex::B->value,
                'sex' => 'unknown',
            ])
            ->assertRedirect();

        $animal = \App\Models\Animal::query()->where('name', 'Bertie')->firstOrFail();
        $this->assertTrue($animal->isPresumedAnnexA());
        $this->assertTrue($animal->isMissingArticleTen());

        $this->actingAs($staff)
            ->get(AnimalTab::Legal->url($animal))
            ->assertOk()
            ->assertSee('Presumed Annex A', false)
            ->assertSee(CitesRegister::NO_ARTICLE_TEN, false);
    }

    public function test_savannah_hybrid_generation_shows_dwa_guidance(): void
    {
        $this->seed(LookupSeeder::class);
        $staff = User::factory()->staff()->create();
        $animal = \App\Models\Animal::factory()->create([
            'species' => 'Savannah cat (F1 serval hybrid)',
            'hybrid_generation' => 'F1',
        ]);

        $this->actingAs($staff)
            ->get(AnimalTab::Legal->url($animal))
            ->assertOk()
            ->assertSee('Generation guidance: yes', false);

        $animal->update(['hybrid_generation' => 'F3']);
        $this->actingAs($staff)
            ->get(AnimalTab::Legal->url($animal))
            ->assertOk()
            ->assertSee('Generation guidance: no', false);
    }

    public function test_article10_certificate_scope_on_register_and_csv(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = \App\Models\Animal::factory()->create(['cites_annex' => CitesAnnex::A]);

        $this->actingAs($staff)
            ->post(route('animals.cites-certificates.store', $animal), [
                'type' => CitesCertificateType::Article10->value,
                'article10_scope' => Article10Scope::SpecimenSpecific->value,
                'certificate_number' => 'GB-A10-SPEC-01',
                'issued_on' => '2026-03-01',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->get(AnimalTab::Legal->url($animal))
            ->assertOk()
            ->assertSee('Specimen-specific', false);

        $csv = (string) $this->actingAs(User::factory()->readonly()->create())
            ->get(route('compliance.cites.csv'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Specimen-specific', $csv);
    }
}