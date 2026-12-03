<?php

namespace App\Import;

use App\Enums\PersonCategory;
use App\Models\Person;
use App\Support\LookupField;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class PersonCsvImporter
{
    /**
     * @return array<string, string>
     */
    public static function targetFields(): array
    {
        return [
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'address_line1' => 'Address line 1',
            'address_line2' => 'Address line 2',
            'town_city' => 'Town / city',
            'county' => 'County',
            'postcode' => 'Postcode',
            'category' => 'Category',
            'flags' => 'Flags (pipe or semicolon separated)',
            'notes' => 'Notes',
            'banned' => 'Banned (yes/no)',
            'homechecked' => 'Homechecked (yes/no)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function asmPresets(): array
    {
        return [
            'ownername' => 'name',
            'owner name' => 'name',
            'personname' => 'name',
            'name' => 'name',
            'emailaddress' => 'email',
            'email address' => 'email',
            'email' => 'email',
            'hometelephone' => 'phone',
            'mobiletelephone' => 'phone',
            'phone' => 'phone',
            'telephone' => 'phone',
            'address' => 'address_line1',
            'address1' => 'address_line1',
            'address_line1' => 'address_line1',
            'address2' => 'address_line2',
            'address_line2' => 'address_line2',
            'town' => 'town_city',
            'city' => 'town_city',
            'town_city' => 'town_city',
            'county' => 'county',
            'postcode' => 'postcode',
            'zippostcode' => 'postcode',
            'ownertype' => 'category',
            'category' => 'category',
            'flags' => 'flags',
            'additionalflags' => 'flags',
            'comments' => 'notes',
            'notes' => 'notes',
            'isbanned' => 'banned',
            'banned' => 'banned',
            'ishomechecked' => 'homechecked',
            'homechecked' => 'homechecked',
        ];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    public static function suggestMapping(array $headers): array
    {
        $presets = self::asmPresets();
        $mapping = [];
        foreach ($headers as $header) {
            $key = strtolower(trim($header));
            if (isset($presets[$key]) && ! isset($mapping[$presets[$key]])) {
                $mapping[$presets[$key]] = $header;
            }
        }

        return $mapping;
    }

    /**
     * @param  list<array{line: int, duplicate?: bool}>  $errors
     * @param  array<string, string>  $decisions
     */
    public static function duplicatesResolved(array $errors, array $decisions): bool
    {
        foreach ($errors as $error) {
            if (empty($error['duplicate'])) {
                continue;
            }
            $d = $decisions[(string) $error['line']] ?? '';
            if ($d !== 'skip' && $d !== 'create') {
                return false;
            }
        }

        return true;
    }

    public static function hasHardErrors(ImportResult $result): bool
    {
        foreach ($result->errors as $error) {
            if (empty($error['duplicate'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, string>  $mapping
     * @param  array<string, string>  $decisions  line => skip|create
     */
    public function run(array $rows, array $mapping, bool $dryRun = true, array $decisions = []): ImportResult
    {
        $result = new ImportResult(wouldCommit: ! $dryRun);

        if (! isset($mapping['name']) || $mapping['name'] === '') {
            $result->addError(0, 'Map a column to Name before importing.');

            return $result;
        }

        $flagAllowed = LookupField::allowedNames('person_flags');
        $flagAllowedLower = array_map('strtolower', $flagAllowed);
        /** @var Collection<int, Person> $people */
        $people = Person::query()->get(['id', 'name', 'email', 'postcode']);

        $apply = function () use ($rows, $mapping, $dryRun, $decisions, $result, $people, $flagAllowed, $flagAllowedLower): void {
            foreach ($rows as $row) {
                $line = (int) ($row['_line'] ?? 0);
                $attributes = $this->mapRow($row, $mapping);

                if ($attributes['name'] === '') {
                    $result->addError($line, 'Name is required.');

                    continue;
                }

                $duplicates = $this->findDuplicates($attributes, $people);
                if ($duplicates !== []) {
                    $decision = $decisions[(string) $line] ?? '';
                    if ($decision !== 'skip' && $decision !== 'create') {
                        $ids = implode(', ', array_map(static fn (Person $p): string => '#'.$p->id.' '.$p->name, $duplicates));
                        $result->errors[] = [
                            'line' => $line,
                            'message' => 'Possible duplicate — choose skip or create: '.$ids,
                            'duplicate' => true,
                            'matches' => array_map(static fn (Person $p): array => [
                                'id' => $p->id,
                                'name' => $p->name,
                                'email' => $p->email,
                                'postcode' => $p->postcode,
                            ], $duplicates),
                        ];

                        continue;
                    }
                    if ($decision === 'skip') {
                        $result->addSkipped($line, 'Skipped as possible duplicate (admin decision).');

                        continue;
                    }
                }

                $category = $this->parseCategory($attributes['category']);
                $flags = $this->parseFlags($attributes['flags'], $flagAllowed, $flagAllowedLower);

                $payload = [
                    'name' => $attributes['name'],
                    'email' => $attributes['email'] !== '' ? $attributes['email'] : null,
                    'phone' => $attributes['phone'] !== '' ? $attributes['phone'] : null,
                    'address_line1' => $attributes['address_line1'] !== '' ? $attributes['address_line1'] : null,
                    'address_line2' => $attributes['address_line2'] !== '' ? $attributes['address_line2'] : null,
                    'town_city' => $attributes['town_city'] !== '' ? $attributes['town_city'] : null,
                    'county' => $attributes['county'] !== '' ? $attributes['county'] : null,
                    'postcode' => $attributes['postcode'] !== '' ? $attributes['postcode'] : null,
                    'category' => $category,
                    'flags' => $flags,
                    'notes' => $attributes['notes'] !== '' ? $attributes['notes'] : null,
                    'banned' => $this->parseBool($attributes['banned']),
                    'homechecked' => $this->parseBool($attributes['homechecked']),
                ];

                if ($dryRun) {
                    $result->created++;

                    continue;
                }

                $person = Person::query()->create($payload);
                $people->push($person);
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
                if ($result->errors !== []) {
                    throw new \RuntimeException('Import aborted because of row errors.');
                }
            });
        } catch (Throwable $e) {
            if ($result->errors === []) {
                $result->addError(0, 'Import failed: '.$e->getMessage());
            }
            $result->created = 0;
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  Collection<int, Person>  $people
     * @return list<Person>
     */
    private function findDuplicates(array $attributes, Collection $people): array
    {
        $matches = [];
        $email = strtolower(trim($attributes['email']));
        if ($email !== '') {
            foreach ($people as $person) {
                if ($person->email !== null && strtolower($person->email) === $email) {
                    $matches[$person->id] = $person;
                }
            }
        }

        if ($matches !== []) {
            return array_values($matches);
        }

        $name = strtolower(trim($attributes['name']));
        $postcode = strtoupper(preg_replace('/\s+/', '', $attributes['postcode']) ?? '');
        if ($name === '' || $postcode === '') {
            return [];
        }

        foreach ($people as $person) {
            $pPost = strtoupper(preg_replace('/\s+/', '', (string) $person->postcode) ?? '');
            if (strtolower($person->name) === $name && $pPost !== '' && $pPost === $postcode) {
                $matches[$person->id] = $person;
            }
        }

        return array_values($matches);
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

    private function parseCategory(string $raw): PersonCategory
    {
        $v = strtolower(trim($raw));
        if ($v === '') {
            return PersonCategory::Adopter;
        }

        return PersonCategory::tryFrom($v)
            ?? match ($v) {
                'adopter', 'owner' => PersonCategory::Adopter,
                'foster', 'fosterer' => PersonCategory::Foster,
                'vet', 'veterinary' => PersonCategory::Vet,
                'volunteer' => PersonCategory::Volunteer,
                'staff', 'employee' => PersonCategory::Staff,
                'donor', 'sponsor' => PersonCategory::Donor,
                default => PersonCategory::Custom,
            };
    }

    private function parseBool(string $raw): bool
    {
        $v = strtolower(trim($raw));

        return in_array($v, ['1', 'y', 'yes', 'true', 'banned'], true);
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
