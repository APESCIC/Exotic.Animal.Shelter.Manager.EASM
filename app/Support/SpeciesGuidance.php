<?php

namespace App\Support;

use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Illuminate\Support\Collection;

class SpeciesGuidance
{
    /**
     * @return Collection<int, array{name: string, scientific_name: string, cites: string, annex: string, dwa: string, active: bool}>
     */
    public static function optionsForForm(?string $currentSpecies = null): Collection
    {
        $list = LookupList::key('species');
        if ($list === null) {
            return collect();
        }

        $values = LookupField::options('species', $currentSpecies)
            ->loadMissing('speciesAttribute');

        return $values->map(fn (LookupValue $value): array => self::payload($value));
    }

    /**
     * @return array{name: string, scientific_name: string, cites: string, annex: string, dwa: string, active: bool}
     */
    public static function payload(LookupValue $value): array
    {
        $attr = $value->speciesAttribute;

        return [
            'name' => $value->name,
            'scientific_name' => $attr?->scientific_name ?? '',
            'cites' => $attr?->citesBadge() ?? 'not checked',
            'annex' => $attr?->annexBadge() ?? 'not checked',
            'dwa' => $attr?->dwaBadge() ?? 'not checked',
            'default_annex' => $attr?->singleLetterAnnex() ?? '',
            'split_annex' => $attr?->isSplitListedAnnex() ? ($attr->annexBadge()) : '',
            'wildlife_listing' => $attr !== null && WildlifeTrade::speciesHasWildlifeListing($attr),
            'active' => $value->active,
        ];
    }

    public static function findByCommonName(string $name): ?LookupValue
    {
        $list = LookupList::key('species');
        if ($list === null || trim($name) === '') {
            return null;
        }

        return $list->values()
            ->with('speciesAttribute')
            ->get()
            ->first(fn (LookupValue $value): bool => strcasecmp($value->name, trim($name)) === 0);
    }

    public static function attributesForName(?string $name): ?SpeciesAttribute
    {
        return self::findByCommonName((string) $name)?->speciesAttribute;
    }

    /**
     * @return array{cites: string, annex: string, dwa: string}
     */
    public static function badgesForName(?string $name): array
    {
        $attr = self::attributesForName($name);
        if ($attr === null) {
            return [
                'cites' => 'not checked',
                'annex' => 'not checked',
                'dwa' => 'not checked',
            ];
        }

        return [
            'cites' => $attr->citesBadge(),
            'annex' => $attr->annexBadge(),
            'dwa' => $attr->dwaBadge(),
        ];
    }
}
