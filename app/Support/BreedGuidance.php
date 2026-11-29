<?php

namespace App\Support;

use App\Models\LookupList;
use App\Models\LookupValue;
use Illuminate\Support\Collection;

class BreedGuidance
{
    /**
     * Breed/morph options for the chosen species, plus generic (any species) rows,
     * plus the current value when it is retired or no longer fits.
     *
     * @return Collection<int, LookupValue>
     */
    public static function optionsForSpecies(?string $speciesName, ?string $currentBreed = null): Collection
    {
        $list = LookupList::key('breed');
        if ($list === null) {
            return LookupField::options('breed_type', $currentBreed);
        }

        $speciesValue = SpeciesGuidance::findByCommonName((string) $speciesName);
        $speciesId = $speciesValue?->id;

        $options = $list->values()
            ->active()
            ->where(function ($query) use ($speciesId): void {
                $query->whereNull('applies_to_species_value_id');
                if ($speciesId !== null) {
                    $query->orWhere('applies_to_species_value_id', $speciesId);
                }
            })
            ->ordered()
            ->get();

        if ($currentBreed !== null && $currentBreed !== '') {
            $current = $list->values()->where('name', $currentBreed)->get();
            if ($current->isEmpty()) {
                // Legacy breed_type category still on the record.
                $legacy = LookupField::options('breed_type', $currentBreed)
                    ->filter(fn (LookupValue $value): bool => $value->name === $currentBreed);
                $options = $options->concat($legacy);
            } else {
                $options = $options->concat($current);
            }
        }

        return $options->unique('id')->values();
    }

    /**
     * @return list<string>
     */
    public static function allowedNames(?string $speciesName, ?string $currentBreed = null): array
    {
        return self::optionsForSpecies($speciesName, $currentBreed)->pluck('name')->all();
    }

    /**
     * JSON payload for the animal form breed select (all active breeds with species id).
     *
     * @return list<array{name: string, species_id: int|null, active: bool}>
     */
    public static function catalog(): array
    {
        $list = LookupList::key('breed');
        if ($list === null) {
            return [];
        }

        return $list->values()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (LookupValue $value): array => [
                'name' => $value->name,
                'species_id' => $value->applies_to_species_value_id,
                'active' => $value->active,
            ])
            ->all();
    }
}
