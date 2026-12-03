<?php

namespace Tests\Feature;

use App\Gdpr\EnglandWalesWorkingDay;
use App\Gdpr\SarDueDate;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Movement;
use App\Models\Person;
use App\Models\SubjectAccessRequest;
use App\Models\User;
use App\Models\WaitingListEntry;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class SubjectAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_january_31_due_date_is_end_of_february_moved_to_working_day(): void
    {
        $received = Carbon::parse('2026-01-31');
        $due = EnglandWalesWorkingDay::addOneMonth($received);
        // 28 Feb 2026 is Saturday → Monday 2 March 2026
        $this->assertSame('2026-03-02', $due->toDateString());
    }

    public function test_clarification_pause_moves_due_date(): void
    {
        $sar = new SubjectAccessRequest([
            'received_on' => '2026-01-10',
            'clarification_asked_on' => '2026-01-12',
            'clarification_answered_on' => '2026-01-17',
        ]);
        $due = SarDueDate::calculate($sar);
        $withoutPause = EnglandWalesWorkingDay::addOneMonth(Carbon::parse('2026-01-10'));
        $this->assertTrue($due->greaterThan($withoutPause));
        $this->assertSame(5, (int) Carbon::parse('2026-01-12')->diffInDays(Carbon::parse('2026-01-17')));
    }

    public function test_extension_disabled_after_first_month(): void
    {
        $sar = SubjectAccessRequest::query()->make([
            'received_on' => now()->subMonths(2)->toDateString(),
        ]);
        $this->assertFalse(SarDueDate::canExtend($sar, now()));
    }

    public function test_export_zip_contains_record_types_and_omits_withheld(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create(['email' => 'sar@example.test']);
        Application::factory()->create(['person_id' => $person->id]);
        WaitingListEntry::factory()->create(['person_id' => $person->id]);
        Movement::factory()->create(['person_id' => $person->id]);

        $sar = SubjectAccessRequest::query()->create([
            'person_id' => $person->id,
            'created_by' => $admin->id,
            'received_on' => now()->toDateString(),
            'due_on' => now()->addMonth()->toDateString(),
        ]);
        $sar->withholds()->create([
            'item_key' => 'notes_placeholder',
            'item_label' => 'Notes',
            'reason' => 'third_party',
        ]);
        $sar->withholds()->create([
            'item_key' => 'applications',
            'item_label' => 'Applications',
            'reason' => 'privilege',
        ]);

        $this->actingAs($admin)
            ->post(route('people.sar.export', [$person, $sar]))
            ->assertOk();

        $path = storage_path('app/'.$sar->fresh()->export_path);
        $this->assertFileExists($path);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('person.csv', $names);
        $this->assertContains('movements.csv', $names);
        $this->assertNotContains('applications.csv', $names);
        $this->assertContains('withheld.csv', $names);

        $this->assertTrue(
            AuditLog::query()->where('action', 'sar_export')->where('auditable_id', $person->id)->exists()
        );
    }

    public function test_only_admins_can_run_sar(): void
    {
        $staff = User::factory()->staff()->create();
        $person = Person::factory()->create();

        $this->actingAs($staff)
            ->get(route('people.sar.index', $person))
            ->assertForbidden();
    }

    public function test_admin_can_create_sar_and_see_due_date(): void
    {
        $admin = User::factory()->admin()->create();
        $person = Person::factory()->create();

        $this->actingAs($admin)
            ->post(route('people.sar.store', $person), [
                'received_on' => '2026-01-31',
            ])
            ->assertRedirect();

        $sar = SubjectAccessRequest::query()->first();
        $this->assertNotNull($sar);
        $this->assertSame('2026-03-02', $sar->due_on->toDateString());
    }
}
