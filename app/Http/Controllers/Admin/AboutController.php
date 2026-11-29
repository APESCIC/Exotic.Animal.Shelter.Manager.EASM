<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AppVersion;
use App\Support\SchemaVersion;
use App\Update\UpdateStateStore;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $updateState = (new UpdateStateStore(storage_path('app/update/state.json')))->read();
        $lastUpdate = null;
        if (is_array($updateState)) {
            $lastUpdate = $updateState['completed_at']
                ?? $updateState['updated_at']
                ?? ($updateState['target_version'] ?? null);
        }

        return view('admin.about', [
            'version' => AppVersion::current(),
            'phpVersion' => PHP_VERSION,
            'databaseDriver' => config('database.default').' ('.config('database.connections.'.config('database.default').'.driver').')',
            'schemaVersion' => (new SchemaVersion)->current(),
            'lastUpdate' => is_string($lastUpdate) ? $lastUpdate : null,
            'changelogUrl' => 'https://github.com/APESCIC/Exotic.Animal.Shelter.Manager.EASM/blob/main/CHANGELOG.md',
        ]);
    }
}