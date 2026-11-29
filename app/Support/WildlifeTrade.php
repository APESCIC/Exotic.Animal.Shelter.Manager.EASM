<?php

namespace App\Support;

use App\Enums\CitesAnnex;
use App\Models\Animal;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Illuminate\Support\Facades\Cache;

class WildlifeTrade
{
    /**
     * @return list<string>
     */
    public static function splitListedSpeciesNames(): array
    {
        return Cache::remember('wildlife.split_listed_species_names', 300, function (): array {
            return LookupValue::query()
                ->with('speciesAttribute')
                ->whereHas('speciesAttribute')
                ->get()
                ->filter(fn (LookupValue $value): bool => $value->speciesAttribute?->isSplitListedAnnex() ?? false)
                ->pluck('name')
                ->values()
                ->all();
        });
    }

    public static function speciesHasWildlifeListing(?SpeciesAttribute $attribute): bool
    {
        if ($attribute === null) {
            return false;
        }

        $cites = strtolower(trim((string) $attribute->cites_appendix));
        $annex = trim((string) $attribute->gb_wtr_annex);

        if ($annex !== '' && strcasecmp($annex, 'none') !== 0) {
            return true;
        }

        return $cites !== '' && ! in_array($cites, ['none', 'n/a', 'na'], true);
    }

    public static function speciesHasWildlifeListingByName(?string $speciesName): bool
    {
        return self::speciesHasWildlifeListing(SpeciesGuidance::attributesForName($speciesName));
    }

    public static function defaultCitesAnnex(?string $speciesName): ?CitesAnnex
    {
        $letter = SpeciesGuidance::attributesForName($speciesName)?->singleLetterAnnex();
        if ($letter === null) {
            return null;
        }

        return CitesAnnex::tryFrom($letter);
    }

    public static function isPresumedAnnexA(Animal $animal): bool
    {
        $attribute = SpeciesGuidance::attributesForName($animal->species);
        if ($attribute === null || ! $attribute->isSplitListedAnnex()) {
            return false;
        }

        return trim((string) $animal->subspecies_or_population) === '';
    }

    public static function isEffectivelyAnnexA(Animal $animal): bool
    {
        if ($animal->cites_annex === CitesAnnex::A) {
            return true;
        }

        return self::isPresumedAnnexA($animal);
    }

    /**
     * DWA guidance for generation-based species (for example Savannah cat).
     */
    public static function suggestedDwaDisplay(?string $speciesName, ?string $hybridGeneration): ?string
    {
        if ($hybridGeneration === null || trim($hybridGeneration) === '') {
            return null;
        }

        $name = strtolower(trim((string) $speciesName));
        if (! str_contains($name, 'savannah cat')) {
            return null;
        }

        $generation = strtoupper(trim($hybridGeneration));
        if ($generation === 'F1') {
            return 'yes';
        }

        if (preg_match('/^F([2-9]|\d{2,})\+?$/', $generation) === 1) {
            return 'no';
        }

        return null;
    }
}
