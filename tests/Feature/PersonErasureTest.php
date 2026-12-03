<?php

namespace Tests\Feature;

use App\Enums\CitesAnnex;
use App\Enums\MovementType;
use App\Gdpr\AnonymisedPerson;
use App\Gdpr\PersonEraser;
use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Movement;
use App\Models\Payment;
use App\Models\Person;
use App\Models\PersonLegalHold;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonErasureTest extends TestCase
{
    use RefreshDatabase;

    public function test_erase_clears_personal_fields_and_relinks_movements(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create([
            'name' => 'Secret Name',
            'email' => 'secret@example.test',
            'phone' => '07123456789',
            'address_line1' => '1 Hidden Lane',
            'postcode' => 'SE1 1AA',
            'notes' => 'Private note',
            'flags' => ['Homechecked'],
        ]);
        $animal = Animal::factory()->create(['name' => 'Kaa']);
        Movement::factory()->create([
            'animal_id' => $animal->id,
            'person_id' => $person->id,
            'type' => MovementType::Adoption,
        ]);

        $this->actingAs($admin)
            ->post(route('people.erase', $person))
            ->assertRedirect(route('people.show', $person));

        $person->refresh();
        $this->assertNotNull($person->anonymised_at);
        $this->assertNull($person->email);
        $this->assertNull($person->phone);
        $this->assertNull($person->address_line1);
        $this->assertNull($person->notes);
        $this->assertSame([], $person->flags ?? []);
        $this->assertNotSame('Secret Name', $person->name);

        $anon = AnonymisedPerson::get();
        $this->assertSame($anon->id, Movement::query()->where('animal_id', $animal->id)->value('person_id'));
        $this->assertSame(AnonymisedPerson::NAME, $anon->name);
    }

    public function test_finance_hold_keeps_name_address_and_date(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create([
            'name' => 'Donor Name',
            'address_line1' => '2 Keep Street',
            'postcode' => 'EC1A 1BB',
        ]);
        Payment::factory()->create([
            'person_id' => $person->id,
            'received_on' => '2024-06-01',
        ]);

        $this->actingAs($admin)->post(route('people.erase', $person));

        $hold = PersonLegalHold::query()->where('hold_type', 'finance')->first();
        $this->assertNotNull($hold);
        $this->assertSame('Donor Name', $hold->held_name);
        $this->assertStringContainsString('2 Keep Street', (string) $hold->held_address);
        $this->assertNotNull($hold->held_on);
        $this->assertNotNull($hold->ends_on);
        $this->assertNull($hold->anonymised_at);
    }

    public function test_expired_hold_is_anonymised_by_command(): void
    {
        $person = Person::factory()->create();
        $hold = PersonLegalHold::query()->create([
            'person_id' => $person->id,
            'hold_type' => 'finance',
            'reason' => 'legal_obligation',
            'held_name' => 'Old Name',
            'held_address' => 'Old Address',
            'held_on' => '2010-01-01',
            'ends_on' => Carbon::yesterday()->toDateString(),
        ]);

        $this->artisan('easm:anonymise-expired-holds')->assertSuccessful();

        $hold->refresh();
        $this->assertNotNull($hold->anonymised_at);
        $this->assertSame('Anonymised', $hold->held_name);
        $this->assertNull($hold->held_address);
    }

    public function test_activity_log_records_erasure_without_personal_data(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create([
            'name' => 'Log Me',
            'email' => 'logme@example.test',
        ]);

        $this->actingAs($admin)->post(route('people.erase', $person));

        $log = AuditLog::query()->where('action', 'erased')->where('auditable_id', $person->id)->first();
        $this->assertNotNull($log);
        $this->assertNull($log->old_values);
        $this->assertSame(['erased' => true], $log->new_values);
        $this->assertStringNotContainsString('logme@example.test', json_encode($log->new_values));
    }

    public function test_cites_hold_created_for_annex_a_movement(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create(['name' => 'Keeper']);
        $animal = Animal::factory()->create([
            'cites_annex' => CitesAnnex::A,
        ]);
        Movement::factory()->create([
            'animal_id' => $animal->id,
            'person_id' => $person->id,
        ]);

        app(PersonEraser::class)->erase($person);

        $this->assertTrue(
            PersonLegalHold::query()->where('hold_type', 'cites_wtr')->where('held_name', 'Keeper')->exists()
        );
    }

    public function test_only_admins_can_erase(): void
    {
        $staff = User::factory()->staff()->create();
        $person = Person::factory()->create();

        $this->actingAs($staff)
            ->post(route('people.erase', $person))
            ->assertForbidden();
    }
}
