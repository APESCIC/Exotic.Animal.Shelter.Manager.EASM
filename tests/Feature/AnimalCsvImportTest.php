<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AnimalCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_animal_import(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('admin.import.animals.create'))
            ->assertForbidden();
    }

    public function test_admin_can_preview_and_import_500_row_fixture(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $fixture = base_path('tests/Fixtures/animals-500.csv');
        $this->assertFileExists($fixture);

        $upload = UploadedFile::fake()->createWithContent(
            'animals-500.csv',
            (string) file_get_contents($fixture),
        );

        $this->actingAs($admin)
            ->post(route('admin.import.animals.upload'), ['csv' => $upload])
            ->assertRedirect(route('admin.import.animals.map'));

        $this->actingAs($admin)
            ->post(route('admin.import.animals.map.store'), [
                'map' => [
                    'name' => 'AnimalName',
                    'identifying_code' => 'ShelterCode',
                    'species' => 'SpeciesName',
                    'sex' => 'Sex',
                    'date_of_birth' => 'DateOfBirth',
                    'colour' => 'BaseColour',
                    'microchip_or_ring' => 'IdentichipNumber',
                    'location' => 'Location',
                    'entry_reason' => 'EntryReason',
                ],
            ])
            ->assertRedirect(route('admin.import.animals.preview'));

        $this->actingAs($admin)
            ->get(route('admin.import.animals.preview'))
            ->assertOk()
            ->assertSee('Would create:', false)
            ->assertSee('500', false);

        $this->actingAs($admin)
            ->post(route('admin.import.animals.commit'))
            ->assertRedirect(route('animals.index'));

        $this->assertSame(500, Animal::query()->count());
        $this->assertNotNull(Animal::query()->where('identifying_code', 'ASM-0001')->first());
    }

    public function test_reimporting_same_file_creates_no_duplicates(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $csv = "ShelterCode,AnimalName,SpeciesName,Sex\nASM-DUP,Dup Animal,Bearded dragon,Male\n";

        $this->importSimple($admin, $csv);
        $this->assertSame(1, Animal::query()->count());

        $this->importSimple($admin, $csv);
        $this->assertSame(1, Animal::query()->count());
    }

    public function test_failed_import_changes_nothing(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $csv = "ShelterCode,AnimalName,SpeciesName,Sex\nASM-OK,Good,Bearded dragon,Male\nASM-BAD,Bad,Bearded dragon,not-a-sex\n";

        $upload = UploadedFile::fake()->createWithContent('bad.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.animals.upload'), ['csv' => $upload]);
        $this->actingAs($admin)->post(route('admin.import.animals.map.store'), [
            'map' => [
                'name' => 'AnimalName',
                'identifying_code' => 'ShelterCode',
                'species' => 'SpeciesName',
                'sex' => 'Sex',
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.import.animals.preview'))
            ->assertOk()
            ->assertSee('Sex must be male', false);

        $this->actingAs($admin)
            ->post(route('admin.import.animals.commit'))
            ->assertRedirect(route('admin.import.animals.create'));

        $this->assertSame(0, Animal::query()->count());
    }

    public function test_row_errors_are_listed_on_preview(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $csv = "ShelterCode,AnimalName,SpeciesName,Sex\nASM-1,,Bearded dragon,Male\n";

        $upload = UploadedFile::fake()->createWithContent('err.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.animals.upload'), ['csv' => $upload]);
        $this->actingAs($admin)->post(route('admin.import.animals.map.store'), [
            'map' => [
                'name' => 'AnimalName',
                'identifying_code' => 'ShelterCode',
                'species' => 'SpeciesName',
                'sex' => 'Sex',
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.import.animals.preview'))
            ->assertOk()
            ->assertSee('Name is required', false);
    }

    private function importSimple(User $admin, string $csv): void
    {
        $upload = UploadedFile::fake()->createWithContent('animals.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.animals.upload'), ['csv' => $upload]);
        $this->actingAs($admin)->post(route('admin.import.animals.map.store'), [
            'map' => [
                'name' => 'AnimalName',
                'identifying_code' => 'ShelterCode',
                'species' => 'SpeciesName',
                'sex' => 'Sex',
            ],
        ]);
        $this->actingAs($admin)->post(route('admin.import.animals.commit'));
    }
}
