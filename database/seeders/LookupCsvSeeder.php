<?php

namespace Database\Seeders;

use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class LookupCsvSeeder extends Seeder
{
    public const CHECKED_ON = '2026-11-23';

    /**
     * Import researched species, breeds and colours. Safe to re-run: adds missing
     * rows only; never overwrites admin-edited attribute fields that already have a value.
     */
    public function run(): void
    {
        $this->call(LookupSeeder::class);
        $this->seedSpecies();
        $this->seedBreeds();
        $this->seedColours();
    }

    private function seedSpecies(): void
    {
        $list = LookupList::key('species');
        if ($list === null) {
            return;
        }

        $order = 10;
        foreach ($this->readCsv('species.csv') as $row) {
            $common = trim((string) ($row['common_name'] ?? ''));
            $scientific = trim((string) ($row['scientific_name'] ?? ''));
            if ($common === '' || $scientific === '') {
                continue;
            }

            foreach (['cites_appendix', 'dwa_listed', 'gb_wtr_annex'] as $field) {
                $value = strtolower(trim((string) ($row[$field] ?? '')));
                if ($value === 'check') {
                    throw new \RuntimeException("Seed species '{$common}' has forbidden 'check' in {$field}.");
                }
            }

            $lookup = LookupValue::query()->firstOrCreate(
                [
                    'lookup_list_id' => $list->id,
                    'name' => $common,
                ],
                [
                    'sort_order' => $order,
                    'active' => true,
                ],
            );
            $order += 10;

            $existing = $lookup->speciesAttribute;
            $payload = [
                'scientific_name' => $scientific,
                'taxonomic_group' => $this->nullable($row['group'] ?? null),
                'cites_appendix' => $this->nullable($row['cites_appendix'] ?? null),
                'dwa_listed' => $this->nullable($row['dwa_listed'] ?? null),
                'gb_wtr_annex' => $this->nullable($row['gb_wtr_annex'] ?? null),
                'notes' => $this->nullable($row['notes'] ?? null),
                'checked_on' => self::CHECKED_ON,
            ];

            if ($existing === null) {
                $lookup->speciesAttribute()->create($payload);

                continue;
            }

            $updates = [];
            foreach (['scientific_name', 'taxonomic_group', 'cites_appendix', 'dwa_listed', 'gb_wtr_annex', 'notes'] as $field) {
                $current = $existing->{$field};
                if (($current === null || $current === '') && ($payload[$field] ?? null) !== null) {
                    $updates[$field] = $payload[$field];
                }
            }
            if ($existing->checked_on === null) {
                $updates['checked_on'] = self::CHECKED_ON;
            }
            if ($updates !== []) {
                $existing->update($updates);
            }
        }
    }

    private function seedBreeds(): void
    {
        $breedList = LookupList::key('breed');
        $speciesList = LookupList::key('species');
        if ($breedList === null || $speciesList === null) {
            return;
        }

        $speciesByScientific = SpeciesAttribute::query()
            ->with('lookupValue')
            ->get()
            ->keyBy(fn (SpeciesAttribute $attr): string => strtolower((string) $attr->scientific_name));

        $order = 10;
        foreach ($this->readCsv('breeds.csv') as $row) {
            $name = trim((string) ($row['breed_or_morph'] ?? ''));
            if ($name === '') {
                continue;
            }

            $scientific = trim((string) ($row['species_scientific_name'] ?? ''));
            $appliesToId = null;
            if ($scientific !== '' && strcasecmp($scientific, '(any species)') !== 0) {
                $match = $speciesByScientific->get(strtolower($scientific));
                $appliesToId = $match?->lookup_value_id;
            }

            $existing = LookupValue::query()
                ->where('lookup_list_id', $breedList->id)
                ->where('name', $name)
                ->where(function ($query) use ($appliesToId): void {
                    if ($appliesToId === null) {
                        $query->whereNull('applies_to_species_value_id');
                    } else {
                        $query->where('applies_to_species_value_id', $appliesToId);
                    }
                })
                ->first();

            if ($existing !== null) {
                continue;
            }

            LookupValue::query()->create([
                'lookup_list_id' => $breedList->id,
                'name' => $name,
                'description' => $this->nullable($row['type'] ?? null),
                'sort_order' => $order,
                'active' => true,
                'applies_to_species_value_id' => $appliesToId,
            ]);
            $order += 10;
        }
    }

    private function seedColours(): void
    {
        $list = LookupList::key('colour');
        if ($list === null) {
            return;
        }

        $order = ((int) $list->values()->max('sort_order')) + 10;
        foreach ($this->readCsv('colours.csv') as $row) {
            $name = trim((string) ($row['colour'] ?? ''));
            if ($name === '') {
                continue;
            }

            $created = LookupValue::query()->firstOrCreate(
                [
                    'lookup_list_id' => $list->id,
                    'name' => $name,
                ],
                [
                    'description' => $this->nullable($row['applies_to'] ?? null),
                    'sort_order' => $order,
                    'active' => true,
                ],
            );

            if ($created->wasRecentlyCreated) {
                $order += 10;
            }
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function readCsv(string $filename): array
    {
        $path = database_path('data/lookups/'.$filename);
        if (! File::exists($path)) {
            throw new \RuntimeException("Missing seed file: {$path}");
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Could not open seed file: {$path}");
        }

        try {
            $header = fgetcsv($handle);
            if ($header === false) {
                return [];
            }
            $header = array_map(static fn ($col): string => trim((string) $col), $header);
            $rows = [];
            while (($data = fgetcsv($handle)) !== false) {
                if ($data === [null] || $data === false) {
                    continue;
                }
                $assoc = [];
                foreach ($header as $i => $key) {
                    $assoc[$key] = isset($data[$i]) ? (string) $data[$i] : '';
                }
                $rows[] = $assoc;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
