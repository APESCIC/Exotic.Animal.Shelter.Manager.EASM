<?php

namespace App\Update;

use App\Backup\BackupException;
use App\Backup\BackupService;
use App\Support\Csv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Full backup + CSV export of rota_shifts, then drop the table (v2.0.0 upgrade).
 */
class RotaShiftRemover
{
    public function __construct(
        private BackupService $backups,
    ) {}

    /**
     * @return string|null Backup id when work ran; null when the table was already gone
     */
    public function exportAndDrop(bool $takeFullBackup = true): ?string
    {
        if (! Schema::hasTable('rota_shifts')) {
            return null;
        }

        if ($takeFullBackup) {
            $id = $this->backups->create();
        } else {
            $started = $this->backups->start();
            $id = $started['id'];
            $this->backups->finalize($id);
        }

        $path = $this->backups->pathFor($id);
        $csvPath = $path.DIRECTORY_SEPARATOR.'rota_shifts.csv';

        $rows = DB::table('rota_shifts')->orderBy('id')->get([
            'id',
            'user_id',
            'starts_at',
            'ends_at',
            'area',
            'notes',
            'created_by',
            'created_at',
            'updated_at',
        ]);

        $csv = Csv::make(
            ['id', 'user_id', 'starts_at', 'ends_at', 'area', 'notes', 'created_by', 'created_at', 'updated_at'],
            $rows->map(fn ($row): array => [
                $row->id,
                $row->user_id,
                $row->starts_at,
                $row->ends_at,
                $row->area,
                $row->notes,
                $row->created_by,
                $row->created_at,
                $row->updated_at,
            ])
        );

        if (file_put_contents($csvPath, $csv) === false) {
            throw new RuntimeException('Could not write the rota_shifts CSV export.');
        }

        if (! is_file($csvPath) || filesize($csvPath) < 1) {
            throw new BackupException('rota_shifts CSV export is missing or empty.');
        }

        Schema::dropIfExists('rota_shifts');

        return $id;
    }
}
