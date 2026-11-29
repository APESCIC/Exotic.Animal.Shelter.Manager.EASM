<?php

namespace Tests\Feature;

use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Database\Seeders\LookupCsvSeeder;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupCsvSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_seed_loads_expected_counts_without_check_values(): void
    {
        $this->seed(LookupCsvSeeder::class);

        $species = LookupList::key('species');
        $breeds = LookupList::key('breed');
        $colours = LookupList::key('colour');
        $this->assertNotNull($species);
        $this->assertNotNull($breeds);
        $this->assertNotNull($colours);

        $this->assertSame(347, $species->values()->count());
        $this->assertSame(347, SpeciesAttribute::query()->count());
        $this->assertSame(477, $breeds->values()->count());
        $this->assertSame(82, $colours->values()->count());

        $this->assertSame(0, SpeciesAttribute::query()->where('cites_appendix', 'check')->count());
        $this->assertSame(0, SpeciesAttribute::query()->where('gb_wtr_annex', 'check')->count());
        $this->assertSame(0, SpeciesAttribute::query()->where('dwa_listed', 'check')->count());

        foreach (['Unknown', 'Normal', 'Mixed', 'Patterned', 'Grey', 'Green', 'Yellow', 'Red', 'Orange', 'Albino', 'Axanthic'] as $name) {
            $this->assertTrue(
                $colours->values()->where('name', $name)->exists(),
                "Expected existing colour '{$name}' to remain",
            );
        }
    }

    public function test_seeder_is_idempotent_and_does_not_clobber_admin_edits(): void
    {
        $this->seed(LookupCsvSeeder::class);

        $attr = SpeciesAttribute::query()->where('scientific_name', 'Python regius')->firstOrFail();
        $attr->update(['notes' => 'Admin edited note', 'gb_wtr_annex' => 'B']);

        $speciesCount = LookupValue::query()->where('lookup_list_id', LookupList::key('species')->id)->count();
        $breedCount = LookupValue::query()->where('lookup_list_id', LookupList::key('breed')->id)->count();
        $colourCount = LookupValue::query()->where('lookup_list_id', LookupList::key('colour')->id)->count();

        $this->seed(LookupCsvSeeder::class);

        $this->assertSame($speciesCount, LookupValue::query()->where('lookup_list_id', LookupList::key('species')->id)->count());
        $this->assertSame($breedCount, LookupValue::query()->where('lookup_list_id', LookupList::key('breed')->id)->count());
        $this->assertSame($colourCount, LookupValue::query()->where('lookup_list_id', LookupList::key('colour')->id)->count());
        $this->assertSame('Admin edited note', $attr->fresh()->notes);
        $this->assertSame('B', $attr->fresh()->gb_wtr_annex);
    }

    public function test_upgrade_fills_empty_gb_wtr_annex_only(): void
    {
        $this->seed(LookupSeeder::class);
        $list = LookupList::key('species');
        $value = $list->values()->create(['name' => 'Royal python (ball python)', 'sort_order' => 1, 'active' => true]);
        SpeciesAttribute::query()->create([
            'lookup_value_id' => $value->id,
            'scientific_name' => 'Python regius',
            'cites_appendix' => 'II',
            'dwa_listed' => 'no',
            'gb_wtr_annex' => null,
            'checked_on' => null,
        ]);

        $this->seed(LookupCsvSeeder::class);

        $attr = $value->fresh()->speciesAttribute;
        $this->assertSame('B', $attr->gb_wtr_annex);
        $this->assertNotNull($attr->checked_on);
    }
}
