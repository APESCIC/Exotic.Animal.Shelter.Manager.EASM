<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\User;
use Database\Seeders\LookupCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnmatchedLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_matches_case_insensitive_and_keeps_unmatched(): void
    {
        $this->seed(LookupCsvSeeder::class);

        $matchedId = DB::table('animals')->insertGetId([
            'name' => 'Case',
            'species' => 'royal PYTHON (ball python)',
            'sex' => 'unknown',
            'colour' => 'yElLoW',
            'breed_type' => null,
            'non_shelter' => 0,
            'is_adoptable' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $unmatchedId = DB::table('animals')->insertGetId([
            'name' => 'Odd',
            'species' => 'Mystery critter XYZ',
            'sex' => 'unknown',
            'colour' => 'Sparkle teal',
            'breed_type' => 'Totally made up morph',
            'non_shelter' => 0,
            'is_adoptable' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_11_29_100300_match_animal_lookup_free_text.php');
        $migration->up();

        $matched = Animal::query()->findOrFail($matchedId);
        $this->assertSame('Royal python (ball python)', $matched->species);
        $this->assertSame('Yellow', $matched->colour);

        $unmatched = Animal::query()->findOrFail($unmatchedId);
        $this->assertSame('Mystery critter XYZ', $unmatched->species);
        $this->assertSame('Sparkle teal', $unmatched->colour);
        $this->assertSame('Totally made up morph', $unmatched->breed_type);
    }

    public function test_admin_sees_unmatched_report_staff_forbidden(): void
    {
        $this->seed(LookupCsvSeeder::class);
        Animal::factory()->create(['species' => 'Not on the list 99', 'colour' => 'Sparkle teal']);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->get(route('admin.lookups.unmatched'))
            ->assertOk()
            ->assertSee('Not on the list 99', false)
            ->assertSee('Sparkle teal', false);

        $this->actingAs($staff)
            ->get(route('admin.lookups.unmatched'))
            ->assertForbidden();
    }
}
