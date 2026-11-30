<?php

namespace Tests\Feature;

use App\Backup\BackupException;
use App\Backup\BackupService;
use App\Models\User;
use App\Update\RotaShiftRemover;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RotaShiftRemoverTest extends TestCase
{
    use RefreshDatabase;

    private string $backupRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupRoot = storage_path('framework/testing/rota-backups-'.uniqid('', true));
        File::ensureDirectoryExists($this->backupRoot);
        config(['easm.backups.path' => $this->backupRoot, 'easm.backups.keep' => 3]);
        $this->app->forgetInstance(BackupService::class);
        $this->app->forgetInstance(RotaShiftRemover::class);

        $this->recreateRotaShiftsTable();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->backupRoot)) {
            File::deleteDirectory($this->backupRoot);
        }

        parent::tearDown();
    }

    public function test_exports_every_row_then_drops_the_table(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        DB::table('rota_shifts')->insert([
            [
                'user_id' => $user->id,
                'starts_at' => '2026-11-30 09:00:00',
                'ends_at' => '2026-11-30 17:00:00',
                'area' => 'Reptile house',
                'notes' => 'Morning feed',
                'created_by' => $other->id,
                'created_at' => '2026-11-29 12:00:00',
                'updated_at' => '2026-11-29 12:00:00',
            ],
            [
                'user_id' => null,
                'starts_at' => '2026-12-01 10:00:00',
                'ends_at' => '2026-12-01 14:00:00',
                'area' => null,
                'notes' => null,
                'created_by' => $user->id,
                'created_at' => '2026-11-29 13:00:00',
                'updated_at' => '2026-11-29 13:00:00',
            ],
        ]);

        $id = $this->app->make(RotaShiftRemover::class)->exportAndDrop(takeFullBackup: true);

        $this->assertNotNull($id);
        $csvPath = $this->backupRoot.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.'rota_shifts.csv';
        $this->assertFileExists($csvPath);

        $csv = (string) file_get_contents($csvPath);
        $this->assertStringContainsString('id,user_id,starts_at,ends_at,area,notes,created_by,created_at,updated_at', $csv);
        $this->assertStringContainsString('Reptile house', $csv);
        $this->assertStringContainsString('Morning feed', $csv);
        $this->assertSame(2, substr_count($csv, "\n") - (str_ends_with($csv, "\n") ? 1 : 0));

        $lines = array_values(array_filter(preg_split("/\r\n|\n|\r/", $csv) ?: []));
        $this->assertCount(3, $lines);

        $this->assertFalse(Schema::hasTable('rota_shifts'));
        $this->assertFileExists($this->backupRoot.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.'database.sql');
    }

    public function test_stops_when_backup_fails(): void
    {
        DB::table('rota_shifts')->insert([
            'user_id' => null,
            'starts_at' => '2026-11-30 09:00:00',
            'ends_at' => '2026-11-30 10:00:00',
            'area' => 'Yard',
            'notes' => null,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->mock(BackupService::class, function ($mock): void {
            $mock->shouldReceive('create')->once()->andThrow(new BackupException('Could not create a backup folder.'));
        });

        try {
            $this->app->make(RotaShiftRemover::class)->exportAndDrop(takeFullBackup: true);
            $this->fail('Expected BackupException was not thrown.');
        } catch (BackupException $e) {
            $this->assertSame('Could not create a backup folder.', $e->getMessage());
        }

        $this->assertTrue(Schema::hasTable('rota_shifts'));
        $this->assertSame(1, DB::table('rota_shifts')->count());
    }

    public function test_noop_when_table_already_gone(): void
    {
        Schema::dropIfExists('rota_shifts');

        $id = $this->app->make(RotaShiftRemover::class)->exportAndDrop(takeFullBackup: true);

        $this->assertNull($id);
    }

    private function recreateRotaShiftsTable(): void
    {
        Schema::dropIfExists('rota_shifts');

        Schema::create('rota_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('area')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
        });
    }
}
