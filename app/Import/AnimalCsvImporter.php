<?php

namespace App\Import;

use App\Enums\AnimalSex;
use App\Models\Animal;
use App\Support\LookupField;
use Illuminate\Support\Facades\DB;
use Throwable;

class AnimalCsvImporter
{
    /**
     * EASM animal fields that can be mapped from CSV columns.
     *
     * @return array<string, string> field => label
     */
    public static function targetFields(): array
    {
        return [
            'name' => 'Name',
            'identifying_code' => 'Identifying code (ASM shelter code)',
            'species' => 'Species',
            'breed_type' => 'Breed',
            'sex' => 'Sex',
            'date_of_birth' => 'Date of birth',
            'age_years' => 'Age (years)',
            'colour' => 'Colour',
            'microchip_or_ring' => 'Microchip or ring',
            'location' => 'Location',
            'entry_reason' => 'Entry reason',
            'flags' => 'Flags (pipe or semicolon separated)',
            'cites' => 'CITES reference',
            'dwa' => 'DWA reference',
            'notes_as_bonded' => 'Bonded animals / notes',
        ];
    }

    /**
     * Common ASM animal export header aliases → EASM field.
     *
     * @return array<string, string> lowercase header => field
     */
    public static function asmPresets(): array
    {
        return [
            'animalname' => 'name',
            'animal name' => 'name',
            'name' => 'name',
            'sheltercode' => 'identifying_code',
            'shelter code' => 'identifying_code',
            'code' => 'identifying_code',
            'identifying_code' => 'identifying_code',
            'speciesname' => 'species',
            'species name' => 'species',
            'species' => 'species',
            'breedname' => 'breed_type',
            'breed name' => 'breed_type',
            'breed' => 'breed_type',
            'breed_type' => 'breed_type',
            'sex' => 'sex',
            'dateofbirth' => 'date_of_birth',
            'date of birth' => 'date_of_birth',
            'dob' => 'date_of_birth',
            'date_of_birth' => 'date_of_birth',
            'age' => 'age_years',
            'ageyears' => 'age_years',
            'age_years' => 'age_years',
            'basecolour' => 'colour',
            'base colour' => 'colour',
            'colour' => 'colour',
            'color' => 'colour',
            'identichipnumber' => 'microchip_or_ring',
            'identichip number' => 'microchip_or_ring',
            'microchip' => 'microchip_or_ring',
            'microchip_or_ring' => 'microchip_or_ring',
            'animalflags' => 'flags',
            'animal flags' => 'flags',
            'flags' => 'flags',
            'location' => 'location',
            'entryreason' => 'entry_reason',
            'entry reason' => 'entry_reason',
            'entry_reason' => 'entry_reason',
            'cites' => 'cites',
            'dwa' => 'dwa',
            'bonded' => 'notes_as_bonded',
            'bondedanimals' => 'notes_as_bonded',
        ];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, string> field => header
     */
    public static function suggestMapping(array $headers): array
    {
        $presets = self::asmPresets();
        $mapping = [];
        foreach ($headers as $header) {
            $key = strtolower(trim($header));
            if (isset($presets[$key])) {
                $field = $presets[$key];
                if (! isset($mapping[$field])) {
                    $mapping[$field] = $header;
                }
            }
        }

        return $mapping;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, string>  $mapping  field => csv header
     */
    public function run(array $rows, array $mapping, bool $dryRun = true): ImportResult
    {
        $result = new ImportResult(wouldCommit: ! $dryRun);

        if (! isset($mapping['name']) || $mapping['name'] === '') {
            $result->addError(0, 'Map a column to Name before importing.');

            return $result;
        }

        $speciesAllowed = LookupField::allowedNames('species');
        $colourAllowed = array_map('strtolower', LookupField::allowedNames('colour'));
        $entryAllowed = array_map('strtolower', LookupField::allowedNames('entry_reason'));
        $flagAllowed = LookupField::allowedNames('flags');
        $flagAllowedLower = array_map('strtolower', $flagAllowed);

        $existingCodes = Animal::query()
            ->whereNotNull('identifying_code')
            ->where('identifying_code', '!=', '')
            ->pluck('id', 'identifying_code')
            ->all();

        $seenCodes = [];

        $apply = function () use (
            $rows,
            $mapping,
            $dryRun,
            $result,
            &$existingCodes,
            &$seenCodes,
            $speciesAllowed,
            $colourAllowed,
            $entryAllowed,
            $flagAllowed,
            $flagAllowedLower,
        ): void {
            foreach ($rows as $row) {
                $line = (int) ($row['_line'] ?? 0);
                $attributes = $this->mapRow($row, $mapping);

                if ($attributes['name'] === '') {
                    $result->addError($line, 'Name is required.');

                    continue;
                }

                $code = $attributes['identifying_code'];
                if ($code !== '') {
                    if (isset($seenCodes[$code])) {
                        $result->addSkipped($line, 'Duplicate identifying code in this file; skipped.', $code);

                        continue;
                    }
                    $seenCodes[$code] = true;

                    if (isset($existingCodes[$code])) {
                        $result->addSkipped($line, 'Animal with this identifying code already exists; skipped.', $code);

                        continue;
                    }
                }

                if ($attributes['species'] === '') {
                    $attributes['species'] = 'Other';
                } else {
                    $matched = $this->matchLookup($attributes['species'], $speciesAllowed);
                    $attributes['species'] = $matched ?? $attributes['species'];
                }

                if ($attributes['colour'] !== '') {
                    $matchedColour = $this->matchLookup($attributes['colour'], array_map(
                        static fn ($n) => $n,
                        LookupField::allowedNames('colour'),
                    ));
                    if ($matchedColour !== null) {
                        $attributes['colour'] = $matchedColour;
                    } elseif (! in_array(strtolower($attributes['colour']), $colourAllowed, true)) {
                        // Keep free text; unmatched report can pick it up later.
                    }
                }

                if ($attributes['entry_reason'] !== '') {
                    $matchedEntry = $this->matchLookup($attributes['entry_reason'], LookupField::allowedNames('entry_reason'));
                    if ($matchedEntry !== null) {
                        $attributes['entry_reason'] = $matchedEntry;
                    } elseif (! in_array(strtolower($attributes['entry_reason']), $entryAllowed, true)) {
                        $attributes['entry_reason'] = null;
                    }
                } else {
                    $attributes['entry_reason'] = null;
                }

                $sex = $this->parseSex($attributes['sex']);
                if ($sex === null) {
                    $result->addError($line, 'Sex must be male, female, unknown or mixed.');

                    continue;
                }

                $flags = $this->parseFlags($attributes['flags'], $flagAllowed, $flagAllowedLower);

                $payload = [
                    'name' => $attributes['name'],
                    'species' => $attributes['species'],
                    'breed_type' => $attributes['breed_type'] !== '' ? $attributes['breed_type'] : null,
                    'sex' => $sex,
                    'date_of_birth' => $this->parseDate($attributes['date_of_birth']),
                    'age_years' => $attributes['age_years'] !== '' && is_numeric($attributes['age_years'])
                        ? (int) $attributes['age_years']
                        : null,
                    'colour' => $attributes['colour'] !== '' ? $attributes['colour'] : null,
                    'identifying_code' => $code !== '' ? $code : null,
                    'microchip_or_ring' => $attributes['microchip_or_ring'] !== '' ? $attributes['microchip_or_ring'] : null,
                    'location' => $attributes['location'] !== '' ? $attributes['location'] : null,
                    'entry_reason' => $attributes['entry_reason'],
                    'flags' => $flags,
                    'cites' => $attributes['cites'] !== '' ? $attributes['cites'] : null,
                    'dwa' => $attributes['dwa'] !== '' ? $attributes['dwa'] : null,
                    'bonded_animals' => $attributes['notes_as_bonded'] !== '' ? $attributes['notes_as_bonded'] : null,
                    'non_shelter' => false,
                    'is_adoptable' => false,
                ];

                if ($dryRun) {
                    $result->created++;

                    continue;
                }

                $animal = Animal::query()->create($payload);
                if ($code !== '') {
                    $existingCodes[$code] = $animal->id;
                }
                $result->created++;
            }
        };

        if ($dryRun) {
            $apply();

            return $result;
        }

        try {
            DB::transaction(function () use ($apply, $result): void {
                $apply();
                if ($result->hasErrors()) {
                    throw new \RuntimeException('Import aborted because of row errors.');
                }
            });
        } catch (Throwable $e) {
            if (! $result->hasErrors()) {
                $result->addError(0, 'Import failed: '.$e->getMessage());
            }
            $result->created = 0;
            $result->updated = 0;
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, string>  $mapping
     * @return array<string, string>
     */
    private function mapRow(array $row, array $mapping): array
    {
        $out = [];
        foreach (array_keys(self::targetFields()) as $field) {
            $header = $mapping[$field] ?? '';
            $out[$field] = ($header !== '' && isset($row[$header])) ? trim((string) $row[$header]) : '';
        }

        return $out;
    }

    /**
     * @param  list<string>  $allowed
     */
    private function matchLookup(string $raw, array $allowed): ?string
    {
        foreach ($allowed as $name) {
            if (strcasecmp($name, $raw) === 0) {
                return $name;
            }
        }

        return null;
    }

    private function parseSex(string $raw): ?AnimalSex
    {
        $v = strtolower(trim($raw));
        if ($v === '') {
            return AnimalSex::Unknown;
        }

        return match ($v) {
            'm', 'male', '1' => AnimalSex::Male,
            'f', 'female', '2' => AnimalSex::Female,
            'u', 'unknown', '0' => AnimalSex::Unknown,
            'mixed', 'pair', 'litter' => AnimalSex::Mixed,
            default => AnimalSex::tryFrom($v),
        };
    }

    private function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            return null;
        }

        return date('Y-m-d', $ts);
    }

    /**
     * @param  list<string>  $flagAllowed
     * @param  list<string>  $flagAllowedLower
     * @return list<string>
     */
    private function parseFlags(string $raw, array $flagAllowed, array $flagAllowedLower): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[|;,]/', $raw) ?: [];
        $out = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $idx = array_search(strtolower($part), $flagAllowedLower, true);
            if ($idx !== false) {
                $out[] = $flagAllowed[$idx];
            }
        }

        return array_values(array_unique($out));
    }
}
