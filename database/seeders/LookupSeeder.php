<?php

namespace Database\Seeders;

use App\Models\LookupList;
use App\Models\LookupValue;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    /**
     * UK exotic-shelter starter lists. Safe to re-run: creates missing lists/values only.
     */
    public function run(): void
    {
        foreach ($this->lists() as $listDef) {
            $list = LookupList::query()->firstOrCreate(
                ['key' => $listDef['key']],
                [
                    'name' => $listDef['name'],
                    'description' => $listDef['description'],
                ],
            );

            foreach ($listDef['values'] as $index => $valueName) {
                LookupValue::query()->firstOrCreate(
                    [
                        'lookup_list_id' => $list->id,
                        'name' => $valueName,
                    ],
                    [
                        'sort_order' => ($index + 1) * 10,
                        'active' => true,
                    ],
                );
            }
        }
    }

    /**
     * @return list<array{key: string, name: string, description: string, values: list<string>}>
     */
    private function lists(): array
    {
        return [
            [
                'key' => 'colour',
                'name' => 'Colour',
                'description' => 'Coat, scale or plumage colour for exotic animals.',
                'values' => [
                    'Albino',
                    'Axanthic',
                    'Green',
                    'Grey',
                    'Mixed',
                    'Normal',
                    'Orange',
                    'Patterned',
                    'Red',
                    'Unknown',
                    'Yellow',
                ],
            ],
            [
                'key' => 'breed_type',
                'name' => 'Breed / type',
                'description' => 'Morph, locality or type labels used on animal records.',
                'values' => [
                    'Captive bred',
                    'Locality',
                    'Morph',
                    'Rescue type',
                    'Unknown',
                    'Wild type',
                ],
            ],
            [
                'key' => 'entry_reason',
                'name' => 'Entry reason',
                'description' => 'Why the animal entered the shelter.',
                'values' => [
                    'Abandoned',
                    'Born in care',
                    'Confiscation',
                    'Owner surrender',
                    'Stray',
                    'Transfer in',
                    'Wildlife rescue',
                    'Other',
                ],
            ],
            [
                'key' => 'death_reason',
                'name' => 'Death reason',
                'description' => 'Cause recorded when an animal dies in care.',
                'values' => [
                    'Died in care',
                    'Euthanasia (welfare)',
                    'Natural causes',
                    'Unknown',
                ],
            ],
            [
                'key' => 'flags',
                'name' => 'Flags',
                'description' => 'Tags that can apply together on an animal record.',
                'values' => [
                    'Bite risk',
                    'Bonded',
                    'Do not handle',
                    'Escape risk',
                    'Quarantine note',
                    'Special diet',
                    'Venomous',
                ],
            ],
            [
                'key' => 'species',
                'name' => 'Species',
                'description' => 'Common names for animals in care. Guidance badges come from species attributes.',
                'values' => [],
            ],
            [
                'key' => 'breed',
                'name' => 'Breed / morph',
                'description' => 'Breeds, morphs and localities linked to a species (or any species).',
                'values' => [],
            ],
            [
                'key' => 'body_covering',
                'name' => 'Body covering',
                'description' => 'Skin, scale, feather or fur type.',
                'values' => [
                    'Scales',
                    'Feathers',
                    'Fur',
                    'Smooth skin',
                    'Exoskeleton',
                    'Unknown',
                ],
            ],
            [
                'key' => 'diet',
                'name' => 'Diet',
                'description' => 'Named diets that can be assigned to animals with a start date.',
                'values' => [
                    'Insects',
                    'Rodents',
                    'Fresh produce',
                    'Prepared mix',
                    'Fish',
                    'Special diet',
                    'Unknown',
                ],
            ],
            [
                'key' => 'person_flags',
                'name' => 'Person flags',
                'description' => 'Short factual tags for people (for example fosterer or volunteer).',
                'values' => [
                    'Fosterer',
                    'Volunteer',
                    'DWA licence holder',
                    'Adopter',
                    'Donor',
                ],
            ],
        ];
    }
}
