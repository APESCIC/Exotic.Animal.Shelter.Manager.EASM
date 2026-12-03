<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Import\AnimalCsvImporter;
use App\Import\CsvReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnimalImportController extends Controller
{
    private const SESSION_KEY = 'animal_csv_import';

    public function create(): View
    {
        return view('admin.import.animals.upload');
    }

    public function storeUpload(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $request->file('csv')->store('imports/animals');
        $absolute = Storage::path($path);
        $parsed = CsvReader::read($absolute);

        $mapping = AnimalCsvImporter::suggestMapping($parsed['headers']);

        session([
            self::SESSION_KEY => [
                'path' => $path,
                'headers' => $parsed['headers'],
                'mapping' => $mapping,
                'row_count' => count($parsed['rows']),
            ],
        ]);

        return redirect()->route('admin.import.animals.map');
    }

    public function map(): View|RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        return view('admin.import.animals.map', [
            'headers' => $state['headers'],
            'mapping' => $state['mapping'],
            'fields' => AnimalCsvImporter::targetFields(),
            'rowCount' => $state['row_count'],
        ]);
    }

    public function storeMap(Request $request): RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $fields = array_keys(AnimalCsvImporter::targetFields());
        $mapping = [];
        foreach ($fields as $field) {
            $header = (string) $request->input('map.'.$field, '');
            if ($header !== '' && in_array($header, $state['headers'], true)) {
                $mapping[$field] = $header;
            }
        }

        if (! isset($mapping['name'])) {
            return back()->withErrors(['map.name' => 'Map a column to Name.'])->withInput();
        }

        $state['mapping'] = $mapping;
        session([self::SESSION_KEY => $state]);

        return redirect()->route('admin.import.animals.preview');
    }

    public function preview(AnimalCsvImporter $importer): View|RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $parsed = CsvReader::read(Storage::path($state['path']));
        $dry = $importer->run($parsed['rows'], $state['mapping'], dryRun: true);

        return view('admin.import.animals.preview', [
            'rowCount' => count($parsed['rows']),
            'sample' => array_slice($parsed['rows'], 0, 10),
            'headers' => $state['headers'],
            'mapping' => $state['mapping'],
            'fields' => AnimalCsvImporter::targetFields(),
            'result' => $dry,
        ]);
    }

    public function commit(AnimalCsvImporter $importer): RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $parsed = CsvReader::read(Storage::path($state['path']));
        $result = $importer->run($parsed['rows'], $state['mapping'], dryRun: false);

        Storage::delete($state['path']);
        session()->forget(self::SESSION_KEY);

        if ($result->hasErrors()) {
            return redirect()
                ->route('admin.import.animals.create')
                ->with('error', 'Import failed; nothing was saved.')
                ->with('import_errors', $result->errors);
        }

        $message = sprintf(
            'Imported %d animal(s). Skipped %d row(s).',
            $result->created,
            $result->skippedCount,
        );

        return redirect()
            ->route('animals.index')
            ->with('status', $message);
    }

    private function stateOrRedirect(): array|RedirectResponse
    {
        $state = session(self::SESSION_KEY);
        if (! is_array($state) || empty($state['path']) || ! Storage::exists($state['path'])) {
            return redirect()
                ->route('admin.import.animals.create')
                ->with('error', 'Upload a CSV file first.');
        }

        return $state;
    }
}
