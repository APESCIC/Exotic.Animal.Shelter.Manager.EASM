<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Import\CsvReader;
use App\Import\PersonCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PersonImportController extends Controller
{
    private const SESSION_KEY = 'person_csv_import';

    public function create(): View
    {
        return view('admin.import.people.upload');
    }

    public function storeUpload(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $request->file('csv')->store('imports/people');
        $parsed = CsvReader::read(Storage::path($path));
        $mapping = PersonCsvImporter::suggestMapping($parsed['headers']);

        session([
            self::SESSION_KEY => [
                'path' => $path,
                'headers' => $parsed['headers'],
                'mapping' => $mapping,
                'row_count' => count($parsed['rows']),
                'decisions' => [],
            ],
        ]);

        return redirect()->route('admin.import.people.map');
    }

    public function map(): View|RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        return view('admin.import.people.map', [
            'headers' => $state['headers'],
            'mapping' => $state['mapping'],
            'fields' => PersonCsvImporter::targetFields(),
            'rowCount' => $state['row_count'],
        ]);
    }

    public function storeMap(Request $request): RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $mapping = [];
        foreach (array_keys(PersonCsvImporter::targetFields()) as $field) {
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

        return redirect()->route('admin.import.people.preview');
    }

    public function preview(PersonCsvImporter $importer): View|RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $parsed = CsvReader::read(Storage::path($state['path']));
        $decisions = $state['decisions'] ?? [];
        $dry = $importer->run($parsed['rows'], $state['mapping'], dryRun: true, decisions: $decisions);

        return view('admin.import.people.preview', [
            'rowCount' => count($parsed['rows']),
            'sample' => array_slice($parsed['rows'], 0, 10),
            'headers' => $state['headers'],
            'mapping' => $state['mapping'],
            'fields' => PersonCsvImporter::targetFields(),
            'result' => $dry,
            'decisions' => $decisions,
            'canCommit' => ! PersonCsvImporter::hasHardErrors($dry)
                && PersonCsvImporter::duplicatesResolved($dry->errors, $decisions),
        ]);
    }

    public function storeDecisions(Request $request): RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $raw = $request->input('decisions', []);
        $decisions = [];
        if (is_array($raw)) {
            foreach ($raw as $line => $choice) {
                $choice = (string) $choice;
                if ($choice === 'skip' || $choice === 'create') {
                    $decisions[(string) $line] = $choice;
                }
            }
        }

        $state['decisions'] = $decisions;
        session([self::SESSION_KEY => $state]);

        return redirect()->route('admin.import.people.preview');
    }

    public function commit(PersonCsvImporter $importer): RedirectResponse
    {
        $state = $this->stateOrRedirect();
        if ($state instanceof RedirectResponse) {
            return $state;
        }

        $parsed = CsvReader::read(Storage::path($state['path']));
        $decisions = $state['decisions'] ?? [];
        $preview = $importer->run($parsed['rows'], $state['mapping'], dryRun: true, decisions: $decisions);

        if (PersonCsvImporter::hasHardErrors($preview)
            || ! PersonCsvImporter::duplicatesResolved($preview->errors, $decisions)) {
            return redirect()
                ->route('admin.import.people.preview')
                ->with('error', 'Resolve duplicate decisions and hard errors before importing.');
        }

        $result = $importer->run($parsed['rows'], $state['mapping'], dryRun: false, decisions: $decisions);

        Storage::delete($state['path']);
        session()->forget(self::SESSION_KEY);

        if ($result->errors !== []) {
            return redirect()
                ->route('admin.import.people.create')
                ->with('error', 'Import failed; nothing was saved.')
                ->with('import_errors', $result->errors);
        }

        return redirect()
            ->route('people.index')
            ->with('status', sprintf(
                'Imported %d person/people. Skipped %d row(s).',
                $result->created,
                $result->skippedCount,
            ));
    }

    private function stateOrRedirect(): array|RedirectResponse
    {
        $state = session(self::SESSION_KEY);
        if (! is_array($state) || empty($state['path']) || ! Storage::exists($state['path'])) {
            return redirect()
                ->route('admin.import.people.create')
                ->with('error', 'Upload a CSV file first.');
        }

        return $state;
    }
}
