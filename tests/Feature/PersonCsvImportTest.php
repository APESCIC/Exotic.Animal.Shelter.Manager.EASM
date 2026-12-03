<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PersonCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_people_import(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('admin.import.people.create'))
            ->assertForbidden();
    }

    public function test_admin_can_preview_and_import_people(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $csv = "OwnerName,EmailAddress,Postcode,OwnerType,HomeTelephone\n".
            "Alex Adopter,alex@example.test,AB1 2CD,adopter,01234567890\n".
            "Blake Foster,blake@example.test,CD3 4EF,foster,09876543210\n";

        $upload = UploadedFile::fake()->createWithContent('people.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.people.upload'), ['csv' => $upload])
            ->assertRedirect(route('admin.import.people.map'));

        $this->actingAs($admin)->post(route('admin.import.people.map.store'), [
            'map' => [
                'name' => 'OwnerName',
                'email' => 'EmailAddress',
                'postcode' => 'Postcode',
                'category' => 'OwnerType',
                'phone' => 'HomeTelephone',
            ],
        ])->assertRedirect(route('admin.import.people.preview'));

        $this->actingAs($admin)->get(route('admin.import.people.preview'))
            ->assertOk()
            ->assertSee('Would create:', false);

        $this->actingAs($admin)->post(route('admin.import.people.commit'))
            ->assertRedirect(route('people.index'));

        $this->assertSame(2, Person::query()->count());
        $this->assertNotNull(Person::query()->where('email', 'alex@example.test')->first());
    }

    public function test_duplicates_require_decision_and_are_not_merged_silently(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        Person::factory()->create([
            'name' => 'Existing Person',
            'email' => 'dup@example.test',
            'postcode' => 'ZZ1 1ZZ',
        ]);

        $csv = "OwnerName,EmailAddress,Postcode\nNew Name,dup@example.test,AA1 1AA\n";
        $upload = UploadedFile::fake()->createWithContent('dup.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.people.upload'), ['csv' => $upload]);
        $this->actingAs($admin)->post(route('admin.import.people.map.store'), [
            'map' => [
                'name' => 'OwnerName',
                'email' => 'EmailAddress',
                'postcode' => 'Postcode',
            ],
        ]);

        $this->actingAs($admin)->get(route('admin.import.people.preview'))
            ->assertOk()
            ->assertSee('Possible duplicates', false)
            ->assertDontSee('Import 1 person', false);

        $this->actingAs($admin)->post(route('admin.import.people.decisions'), [
            'decisions' => ['2' => 'skip'],
        ])->assertRedirect(route('admin.import.people.preview'));

        $this->actingAs($admin)->post(route('admin.import.people.commit'))
            ->assertRedirect(route('people.index'));

        $this->assertSame(1, Person::query()->count());
    }

    public function test_failed_people_import_changes_nothing(): void
    {
        $this->seed(LookupSeeder::class);
        $admin = User::factory()->admin()->create();
        $csv = "OwnerName,EmailAddress\n,missing-name@example.test\n";

        $upload = UploadedFile::fake()->createWithContent('bad.csv', $csv);
        $this->actingAs($admin)->post(route('admin.import.people.upload'), ['csv' => $upload]);
        $this->actingAs($admin)->post(route('admin.import.people.map.store'), [
            'map' => [
                'name' => 'OwnerName',
                'email' => 'EmailAddress',
            ],
        ]);

        $this->actingAs($admin)->get(route('admin.import.people.preview'))
            ->assertOk()
            ->assertSee('Name is required', false);

        $this->actingAs($admin)->post(route('admin.import.people.commit'))
            ->assertRedirect(route('admin.import.people.preview'));

        $this->assertSame(0, Person::query()->count());
    }
}
