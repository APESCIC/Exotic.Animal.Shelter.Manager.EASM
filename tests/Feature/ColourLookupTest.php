<?php

namespace Tests\Feature;

use App\Models\LookupList;
use Database\Seeders\LookupCsvSeeder;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ColourLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_install_has_eighty_two_colours_keeping_existing_eleven(): void
    {
        $this->seed(LookupSeeder::class);
        $before = LookupList::key('colour')?->values()->pluck('name')->sort()->values()->all();
        $this->assertSame([
            'Albino', 'Axanthic', 'Green', 'Grey', 'Mixed', 'Normal', 'Orange', 'Patterned', 'Red', 'Unknown', 'Yellow',
        ], $before);

        $this->seed(LookupCsvSeeder::class);
        $colours = LookupList::key('colour');
        $this->assertNotNull($colours);
        $this->assertSame(82, $colours->values()->count());

        foreach ($before as $name) {
            $this->assertTrue($colours->values()->where('name', $name)->exists());
        }
    }
}
