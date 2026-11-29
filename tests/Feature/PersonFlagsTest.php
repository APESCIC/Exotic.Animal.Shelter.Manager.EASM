<?php

namespace Tests\Feature;

use App\Models\LookupList;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonFlagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_person_flags_multiselect_and_filter(): void
    {
        $this->seed(LookupSeeder::class);
        $staff = User::factory()->staff()->create();
        $list = LookupList::key('person_flags');
        $this->assertNotNull($list);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.lookups.values.store', $list), [
                'name' => 'Reptile fosterer',
                'sort_order' => 90,
                'active' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('people.store'), [
                'name' => 'Alex Foster',
                'category' => 'foster',
                'flags' => ['Fosterer', 'Reptile fosterer'],
            ])
            ->assertRedirect();

        $person = Person::query()->where('name', 'Alex Foster')->firstOrFail();
        $this->assertSame(['Fosterer', 'Reptile fosterer'], $person->flags);

        $this->actingAs($staff)
            ->get(route('people.index', ['person_flag' => 'Reptile fosterer']))
            ->assertOk()
            ->assertSee('Alex Foster', false);
    }
}
