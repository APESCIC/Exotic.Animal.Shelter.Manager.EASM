<?php

namespace Tests\Feature;

use App\Enums\AnimalTab;
use App\Enums\ObservationTypeKind;
use App\Models\Animal;
use App\Models\AnimalObservation;
use App\Models\DiaryTask;
use App\Models\Enclosure;
use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\ObservationType;
use App\Models\User;
use App\Services\ObservationConcernSync;
use Database\Seeders\ObservationTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StructuredObservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_observation_types_staff_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $list = LookupList::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.observation-types.store'), [
                'name' => 'Eaten',
                'kind' => ObservationTypeKind::ValueList->value,
                'lookup_list_id' => $list->id,
                'sort_order' => 10,
                'active' => '1',
            ])
            ->assertRedirect(route('admin.observation-types.index'));

        $this->assertDatabaseHas('observation_types', ['name' => 'Eaten']);

        $this->actingAs($staff)
            ->post(route('admin.observation-types.store'), [
                'name' => 'Blocked',
                'kind' => ObservationTypeKind::FreeText->value,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_set_sheet_values_and_suppress_blanks(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.observation-types.store'), [
                'name' => 'Seen',
                'kind' => ObservationTypeKind::FreeText->value,
                'sort_order' => 5,
                'sheet_values' => 'Seen|Not seen',
                'suppress_blanks' => '1',
                'active' => '1',
            ])
            ->assertRedirect(route('admin.observation-types.index'));

        $type = ObservationType::query()->where('name', 'Seen')->sole();
        $this->assertSame('Seen|Not seen', $type->sheet_values);
        $this->assertSame(['Seen', 'Not seen'], $type->sheetValueOptions());
        $this->assertTrue($type->suppress_blanks);

        $this->actingAs($admin)
            ->put(route('admin.observation-types.update', $type), [
                'name' => 'Seen',
                'kind' => ObservationTypeKind::FreeText->value,
                'sort_order' => 5,
                'sheet_values' => 'Seen|Not seen|Unsure',
                'suppress_blanks' => '0',
                'creates_concern_task' => '0',
                'active' => '1',
            ])
            ->assertRedirect(route('admin.observation-types.index'));

        $type->refresh();
        $this->assertSame('Seen|Not seen|Unsure', $type->sheet_values);
        $this->assertFalse($type->suppress_blanks);
        $this->assertFalse($type->creates_concern_task);
    }

    public function test_observation_type_sort_order_sets_sheet_column_order(): void
    {
        $staff = User::factory()->staff()->create();
        $enclosure = Enclosure::factory()->create();
        Animal::factory()->create(['enclosure_id' => $enclosure->id]);
        ObservationType::factory()->create(['name' => 'SheetColLate', 'sort_order' => 20]);
        ObservationType::factory()->create(['name' => 'SheetColEarly', 'sort_order' => 10]);

        $ordered = ObservationType::query()->active()->ordered()->pluck('name')->all();
        $this->assertSame(['SheetColEarly', 'SheetColLate'], array_values(array_intersect($ordered, ['SheetColEarly', 'SheetColLate'])));

        $this->actingAs($staff)
            ->get(route('observations.bulk', ['enclosure_id' => $enclosure->id]))
            ->assertOk()
            ->assertSeeInOrder(['SheetColEarly', 'SheetColLate']);
    }

    public function test_value_list_and_free_text_render_on_create_form(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['species' => 'Bearded dragon']);
        $list = LookupList::factory()->create();
        $yes = LookupValue::factory()->create(['lookup_list_id' => $list->id, 'name' => 'Yes']);

        ObservationType::factory()->create([
            'name' => 'Eaten',
            'kind' => ObservationTypeKind::ValueList,
            'lookup_list_id' => $list->id,
            'species_filter' => ['Bearded dragon'],
        ]);

        ObservationType::factory()->create([
            'name' => 'Notes',
            'kind' => ObservationTypeKind::FreeText,
            'species_filter' => ['Bearded dragon'],
        ]);

        $this->actingAs($staff)
            ->get(route('animals.observations.create', $animal))
            ->assertOk()
            ->assertSee('Eaten', false)
            ->assertSee('Notes', false)
            ->assertSee('Yes', false);
    }

    public function test_species_filter_hides_types(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['species' => 'Corn snake']);

        ObservationType::factory()->create([
            'name' => 'Shedding',
            'species_filter' => ['Bearded dragon'],
        ]);

        $this->actingAs($staff)
            ->get(route('animals.observations.create', $animal))
            ->assertOk()
            ->assertDontSee('Shedding', false);
    }

    public function test_observation_type_seeder_is_idempotent(): void
    {
        $this->seed(ObservationTypeSeeder::class);
        $first = ObservationType::query()->count();

        $this->seed(ObservationTypeSeeder::class);
        $second = ObservationType::query()->count();

        $this->assertSame($first, $second);
        $this->assertGreaterThan(0, $second);
    }

    public function test_starter_types_match_royal_python_on_fresh_seed(): void
    {
        $this->seed(ObservationTypeSeeder::class);

        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create(['species' => 'Royal python']);

        $this->actingAs($staff)
            ->get(route('animals.observations.create', $animal))
            ->assertOk()
            ->assertSee('Eaten')
            ->assertSee('Shedding')
            ->assertSee('Basking')
            ->assertDontSee('Vocalisation');
    }

    public function test_seeder_upgrades_legacy_demo_filters_but_skips_admin_edits(): void
    {
        $legacy = ObservationType::factory()->create([
            'name' => 'Eaten',
            'kind' => ObservationTypeKind::ValueList,
            'species_filter' => ObservationTypeSeeder::LEGACY_REPTILE_SPECIES,
            'sort_order' => 10,
        ]);
        $edited = ObservationType::factory()->create([
            'name' => 'Shedding',
            'kind' => ObservationTypeKind::ValueList,
            'species_filter' => ['Corn snake'],
            'sort_order' => 40,
        ]);

        $this->seed(ObservationTypeSeeder::class);

        $this->assertSame(ObservationTypeSeeder::REPTILE_SPECIES, $legacy->fresh()->species_filter);
        $this->assertSame(['Corn snake'], $edited->fresh()->species_filter);
    }

    public function test_volunteer_can_store_readonly_forbidden(): void
    {
        $volunteer = User::factory()->volunteer()->create();
        $readonly = User::factory()->readonly()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($volunteer)
            ->post(route('animals.observations.store', $animal), [
                'observed_on' => '2026-11-20',
                'body' => 'Ate well',
            ])
            ->assertRedirect(AnimalTab::Log->url($animal));

        $this->actingAs($readonly)
            ->post(route('animals.observations.store', $animal), [
                'observed_on' => '2026-11-20',
                'body' => 'Blocked',
            ])
            ->assertForbidden();
    }

    public function test_bulk_three_ticked_create_three_unticked_skipped(): void
    {
        $staff = User::factory()->staff()->create();
        $enclosure = Enclosure::factory()->create();
        $list = LookupList::factory()->create();
        $value = LookupValue::factory()->create(['lookup_list_id' => $list->id, 'name' => 'Yes']);
        $type = ObservationType::factory()->create([
            'name' => 'Eaten',
            'kind' => ObservationTypeKind::ValueList,
            'lookup_list_id' => $list->id,
        ]);

        $included = Animal::factory()->count(3)->create(['enclosure_id' => $enclosure->id]);
        $skipped = Animal::factory()->create(['enclosure_id' => $enclosure->id]);

        $rows = [];
        foreach ($included as $animal) {
            $rows[$animal->id] = [
                'include' => '1',
                'types' => [$type->id => (string) $value->id],
            ];
        }

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), [
                'observed_on' => '2026-11-21',
                'enclosure_id' => $enclosure->id,
                'rows' => $rows,
            ])
            ->assertRedirect();

        $this->assertSame(3, AnimalObservation::query()->count());
        $this->assertSame(0, $skipped->observations()->count());
    }

    public function test_bulk_sheet_defaults_to_whole_shelter_and_enclosure_filter(): void
    {
        $staff = User::factory()->staff()->create();
        $reptile = Enclosure::factory()->create(['name' => 'Reptile house']);
        $bird = Enclosure::factory()->create(['name' => 'Aviary']);
        $inReptile = Animal::factory()->create(['enclosure_id' => $reptile->id, 'name' => 'SheetPython']);
        $inBird = Animal::factory()->create(['enclosure_id' => $bird->id, 'name' => 'SheetParrot']);

        $this->actingAs($staff)
            ->get(route('observations.bulk'))
            ->assertOk()
            ->assertSee('SheetPython', false)
            ->assertSee('SheetParrot', false)
            ->assertSee('Daily observations', false);

        $this->actingAs($staff)
            ->get(route('observations.bulk', ['enclosure_id' => $reptile->id]))
            ->assertOk()
            ->assertSee('SheetPython', false)
            ->assertDontSee('SheetParrot', false);
    }

    public function test_concern_column_creates_one_diary_task_and_edit_does_not_duplicate(): void
    {
        $staff = User::factory()->staff()->create();
        $enclosure = Enclosure::factory()->create();
        $animal = Animal::factory()->create(['enclosure_id' => $enclosure->id, 'name' => 'ConcernSnake']);
        $type = ObservationType::factory()->create([
            'name' => 'Concern',
            'kind' => ObservationTypeKind::FreeText,
            'creates_concern_task' => true,
            'suppress_blanks' => true,
        ]);

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), [
                'observed_on' => '2026-11-21',
                'enclosure_id' => $enclosure->id,
                'rows' => [
                    $animal->id => [
                        'include' => '1',
                        'types' => [$type->id => 'Looks lethargic'],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, DiaryTask::query()->count());
        $task = DiaryTask::query()->sole();
        $this->assertSame($animal->id, $task->animal_id);
        $this->assertStringContainsString('Looks lethargic', (string) $task->body);
        $this->assertSame(
            app(ObservationConcernSync::class)->reminderKey($animal->id, $type->id, '2026-11-21'),
            $task->reminder_key,
        );

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), [
                'observed_on' => '2026-11-21',
                'enclosure_id' => $enclosure->id,
                'rows' => [
                    $animal->id => [
                        'include' => '1',
                        'types' => [$type->id => 'Still lethargic, not eating'],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, DiaryTask::query()->count());
        $this->assertStringContainsString('Still lethargic, not eating', (string) DiaryTask::query()->sole()->body);
    }

    public function test_bulk_sheet_values_and_suppress_blanks(): void
    {
        $staff = User::factory()->staff()->create();
        $enclosure = Enclosure::factory()->create();
        $animal = Animal::factory()->create(['enclosure_id' => $enclosure->id]);
        $seen = ObservationType::factory()->create([
            'name' => 'Presence',
            'kind' => ObservationTypeKind::FreeText,
            'sheet_values' => 'Seen|Not seen',
            'suppress_blanks' => true,
        ]);
        $notes = ObservationType::factory()->create([
            'name' => 'Notes',
            'kind' => ObservationTypeKind::FreeText,
            'suppress_blanks' => false,
        ]);

        $this->actingAs($staff)
            ->get(route('observations.bulk', ['enclosure_id' => $enclosure->id]))
            ->assertOk()
            ->assertSee('Seen', false)
            ->assertSee('Not seen', false);

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), [
                'observed_on' => '2026-11-21',
                'enclosure_id' => $enclosure->id,
                'rows' => [
                    $animal->id => [
                        'include' => '1',
                        'types' => [
                            $seen->id => 'Seen',
                            $notes->id => '',
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('animal_observations', [
            'animal_id' => $animal->id,
            'observation_type_id' => $seen->id,
            'value_text' => 'Seen',
        ]);
        $this->assertDatabaseHas('animal_observations', [
            'animal_id' => $animal->id,
            'observation_type_id' => $notes->id,
            'value_text' => null,
        ]);
        $this->assertSame(2, AnimalObservation::query()->count());
    }

    public function test_bulk_save_same_animal_type_date_updates_instead_of_duplicating(): void
    {
        $staff = User::factory()->staff()->create();
        $enclosure = Enclosure::factory()->create();
        $list = LookupList::factory()->create();
        $yes = LookupValue::factory()->create(['lookup_list_id' => $list->id, 'name' => 'Yes']);
        $no = LookupValue::factory()->create(['lookup_list_id' => $list->id, 'name' => 'No']);
        $type = ObservationType::factory()->create([
            'name' => 'Eaten',
            'kind' => ObservationTypeKind::ValueList,
            'lookup_list_id' => $list->id,
        ]);
        $animal = Animal::factory()->create(['enclosure_id' => $enclosure->id]);

        $payload = [
            'observed_on' => '2026-11-21',
            'enclosure_id' => $enclosure->id,
            'rows' => [
                $animal->id => [
                    'include' => '1',
                    'types' => [$type->id => (string) $yes->id],
                ],
            ],
        ];

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), $payload)
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('observations.bulk.store'), [
                ...$payload,
                'rows' => [
                    $animal->id => [
                        'include' => '1',
                        'types' => [$type->id => (string) $no->id],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, AnimalObservation::query()->count());
        $saved = AnimalObservation::query()->sole();
        $this->assertSame($animal->id, $saved->animal_id);
        $this->assertSame($type->id, $saved->observation_type_id);
        $this->assertTrue($saved->observed_on->isSameDay('2026-11-21'));
        $this->assertSame($no->id, $saved->lookup_value_id);
    }

    public function test_author_edit_within_24_hours_after_forbidden_admin_always(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $animal = Animal::factory()->create();
        $observation = AnimalObservation::factory()->create([
            'animal_id' => $animal->id,
            'user_id' => $staff->id,
            'body' => 'Original',
            'observed_on' => '2026-11-20',
        ]);

        $this->actingAs($staff)
            ->put(route('animals.observations.update', [$animal, $observation]), [
                'observed_on' => '2026-11-20',
                'body' => 'Updated soon',
            ])
            ->assertRedirect(AnimalTab::Log->url($animal));

        Carbon::setTestNow('2026-11-22 10:00:00');

        $this->actingAs($staff)
            ->put(route('animals.observations.update', [$animal, $observation->fresh()]), [
                'observed_on' => '2026-11-20',
                'body' => 'Too late',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('animals.observations.update', [$animal, $observation->fresh()]), [
                'observed_on' => '2026-11-20',
                'body' => 'Admin fix',
            ])
            ->assertRedirect(AnimalTab::Log->url($animal));

        Carbon::setTestNow();
    }

    public function test_updates_and_deletes_create_audit_logs(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create();
        $observation = AnimalObservation::factory()->create([
            'animal_id' => $animal->id,
            'user_id' => $staff->id,
            'body' => 'Note',
            'observed_on' => '2026-11-20',
        ]);

        $this->actingAs($staff)
            ->put(route('animals.observations.update', [$animal, $observation]), [
                'observed_on' => '2026-11-20',
                'body' => 'Changed',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => $observation->getMorphClass(),
            'auditable_id' => $observation->id,
            'action' => 'updated',
        ]);

        $this->actingAs($staff)
            ->delete(route('animals.observations.destroy', [$animal, $observation->fresh()]))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => $observation->getMorphClass(),
            'action' => 'deleted',
        ]);
    }

    public function test_legacy_free_text_displays_on_log_tab(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create();
        AnimalObservation::factory()->create([
            'animal_id' => $animal->id,
            'body' => 'Legacy shed note',
            'observation_type_id' => null,
            'observed_on' => '2026-11-10',
        ]);

        $this->actingAs($staff)
            ->get(AnimalTab::Log->url($animal))
            ->assertOk()
            ->assertSee('Legacy shed note', false);
    }

    public function test_type_filter_limits_to_thirty_day_window(): void
    {
        $staff = User::factory()->staff()->create();
        $animal = Animal::factory()->create();
        $type = ObservationType::factory()->create(['name' => 'Eaten']);

        AnimalObservation::factory()->create([
            'animal_id' => $animal->id,
            'observation_type_id' => $type->id,
            'value_text' => 'Recent',
            'observed_on' => now()->subDays(10),
        ]);

        AnimalObservation::factory()->create([
            'animal_id' => $animal->id,
            'observation_type_id' => $type->id,
            'value_text' => 'Old entry',
            'observed_on' => now()->subDays(45),
        ]);

        $this->actingAs($staff)
            ->get(AnimalTab::Log->url($animal).'?observation_type='.$type->id)
            ->assertOk()
            ->assertSee('Recent', false)
            ->assertDontSee('Old entry', false);
    }
}
