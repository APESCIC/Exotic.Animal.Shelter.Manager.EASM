<?php

namespace App\Http\Requests;

use App\Enums\AnimalSex;
use App\Enums\CitesAnnex;
use App\Enums\WildlifeSource;
use App\Support\WildlifeTrade;
use App\Enums\CustomFieldType;
use App\Enums\UserRole;
use App\Models\Animal;
use App\Models\CustomFieldDefinition;
use App\Support\BreedGuidance;
use App\Support\LookupField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role;

        return $role instanceof UserRole && $role->canManageAnimals();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $animal = $this->route('animal');
        $animal = $animal instanceof Animal ? $animal : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'species_pick' => ['nullable', 'string', 'max:255'],
            'species_other' => ['nullable', 'string', 'max:255'],
            'species' => ['required', 'string', 'max:255'],
            'breed_type' => ['nullable', 'string', 'max:255'],
            'sex' => ['required', Rule::enum(AnimalSex::class)],
            'date_of_birth' => ['nullable', 'date'],
            'age_years' => ['nullable', 'integer', 'min:0', 'max:200'],
            'colour' => ['nullable', 'string', 'max:255', Rule::in(LookupField::allowedNames('colour', $animal?->colour))],
            'body_covering' => ['nullable', 'string', 'max:255', Rule::in(LookupField::allowedNames('body_covering', $animal?->body_covering))],
            'subspecies_or_population' => ['nullable', 'string', 'max:255'],
            'wildlife_source' => ['nullable', Rule::enum(WildlifeSource::class)],
            'hybrid_generation' => ['nullable', 'string', 'max:32'],
            'identifying_code' => ['nullable', 'string', 'max:255'],
            'microchip_or_ring' => ['nullable', 'string', 'max:255'],
            'flags' => ['nullable', 'array'],
            'flags.*' => ['string', 'max:255', Rule::in(LookupField::allowedNames('flags', $animal?->flags))],
            'location' => ['nullable', 'string', 'max:255'],
            'bonded_animals' => ['nullable', 'string', 'max:255'],
            'entry_reason' => ['nullable', 'string', 'max:255', Rule::in(LookupField::allowedNames('entry_reason', $animal?->entry_reason))],
            'non_shelter' => ['sometimes', 'boolean'],
            'is_adoptable' => ['sometimes', 'boolean'],
            'deceased_at' => ['nullable', 'date'],
            'death_reason' => ['nullable', 'string', 'max:255', Rule::in(LookupField::allowedNames('death_reason', $animal?->death_reason))],
            'enclosure_id' => ['nullable', 'integer', Rule::exists('enclosures', 'id')],
            'cites' => ['nullable', 'string', 'max:255'],
            'cites_annex' => ['nullable', Rule::enum(CitesAnnex::class)],
            'cites_exempt_annex_x' => ['sometimes', 'boolean'],
            'cites_exemption_note' => ['nullable', 'string', 'max:2000'],
            'dwa' => ['nullable', 'string', 'max:255'],
            'primary_photo' => ['nullable', 'image', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $animal = $this->route('animal');
            $animal = $animal instanceof Animal ? $animal : null;

            $pick = (string) $this->input('species_pick', '');
            if ($pick === '__other__') {
                if (trim((string) $this->input('species_other', '')) === '') {
                    $validator->errors()->add('species_other', 'Type the species name when choosing Other.');
                }
            } elseif ($pick !== '') {
                $allowed = LookupField::allowedNames('species', $animal?->species);
                if (! in_array($pick, $allowed, true)) {
                    $validator->errors()->add('species_pick', 'Choose a species from the list, or Other (type in).');
                }
            }

            $species = (string) $this->input('species', '');
            $breed = $this->input('breed_type');
            if ($breed !== null && $breed !== '') {
                $keepCurrent = $animal !== null && strcasecmp((string) $animal->species, $species) === 0
                    ? $animal->breed_type
                    : null;
                $allowedBreeds = BreedGuidance::allowedNames($species, $keepCurrent);
                if (! in_array($breed, $allowedBreeds, true)) {
                    $validator->errors()->add('breed_type', 'Choose a breed that fits the selected species.');
                }
            }

            $isCreate = ! $this->route('animal') instanceof Animal;

            $definitions = CustomFieldDefinition::query()
                ->active()
                ->forAnimal()
                ->get()
                ->filter(function (CustomFieldDefinition $definition) use ($species, $isCreate): bool {
                    if (! $definition->appliesToSpecies($species)) {
                        return false;
                    }

                    return ! $isCreate || $definition->show_on_new_record;
                });

            foreach ($definitions as $definition) {
                if (! $definition->is_mandatory) {
                    continue;
                }

                $raw = $this->input('custom_fields.'.$definition->id);
                $normalized = $definition->normalizeStoredValue(
                    $definition->type === CustomFieldType::Boolean ? ($raw ?? '0') : $raw,
                );

                // Boolean "No" (0) is a completed answer, not empty.
                $empty = $definition->type === CustomFieldType::Boolean
                    ? ($normalized !== '0' && $normalized !== '1')
                    : ($normalized === null || $normalized === '');

                if ($empty) {
                    $validator->errors()->add(
                        'custom_fields.'.$definition->id,
                        $definition->label.' is required.',
                    );
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $flags = $this->input('flags', []);
        if (! is_array($flags)) {
            $flags = $flags === null || $flags === '' ? [] : [$flags];
        }

        $animal = $this->route('animal');
        $animal = $animal instanceof Animal ? $animal : null;

        if (! $this->filled('species_pick') && $this->filled('species')) {
            $incoming = trim((string) $this->input('species'));
            $allowed = LookupField::allowedNames('species', $animal?->species);
            if (in_array($incoming, $allowed, true)) {
                $this->merge(['species_pick' => $incoming]);
            } else {
                $this->merge([
                    'species_pick' => '__other__',
                    'species_other' => $incoming,
                ]);
            }
        }

        $pick = (string) $this->input('species_pick', '');
        $species = $pick === '__other__'
            ? trim((string) $this->input('species_other', ''))
            : ($pick !== '' ? trim($pick) : trim((string) $this->input('species', '')));

        $isCreate = ! $this->route('animal') instanceof Animal;
        $annexDefault = null;
        if ($isCreate && ! $this->filled('cites_annex') && $species !== '') {
            $annexDefault = WildlifeTrade::defaultCitesAnnex($species)?->value;
        }

        $merge = [
            'non_shelter' => $this->boolean('non_shelter'),
            'is_adoptable' => $this->boolean('is_adoptable'),
            'cites_exempt_annex_x' => $this->boolean('cites_exempt_annex_x'),
            'flags' => array_values(array_filter($flags, static fn ($v): bool => $v !== null && $v !== '')),
            'species' => $species,
            'breed_type' => $this->blankToNull('breed_type'),
            'colour' => $this->blankToNull('colour'),
            'body_covering' => $this->blankToNull('body_covering'),
            'subspecies_or_population' => $this->blankToNull('subspecies_or_population'),
            'hybrid_generation' => $this->blankToNull('hybrid_generation'),
            'microchip_or_ring' => $this->blankToNull('microchip_or_ring'),
            'wildlife_source' => $this->blankToNull('wildlife_source'),
            'entry_reason' => $this->blankToNull('entry_reason'),
            'death_reason' => $this->blankToNull('death_reason'),
        ];

        if ($annexDefault !== null) {
            $merge['cites_annex'] = $annexDefault;
        }

        $this->merge($merge);
    }

    private function blankToNull(string $key): ?string
    {
        $value = $this->input($key);

        return $value === null || $value === '' ? null : (string) $value;
    }
}
