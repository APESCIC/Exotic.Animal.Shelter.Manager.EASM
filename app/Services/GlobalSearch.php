<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Person;
use App\Models\User;

class GlobalSearch
{
    public const MIN_LENGTH = 2;

    public const LIMIT_PER_GROUP = 8;

    /**
     * @return list<array{key: string, label: string, more_url: string, items: list<array{type: string, title: string, subtitle: string, url: string}>}>
     */
    public function search(string $term, int $limit = self::LIMIT_PER_GROUP, ?User $user = null): array
    {
        $user ??= auth()->user();
        $role = $user?->role;
        $parsed = $this->parse($term);
        $query = $parsed['query'];
        $prefix = $parsed['prefix'];

        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }

        $want = $prefix === null
            ? ['animals', 'people', 'enclosures', 'cites']
            : [$prefix];

        $groups = [];

        if (in_array('animals', $want, true)) {
            $groups[] = [
                'key' => 'animals',
                'label' => 'Animals',
                'more_url' => route('animals.index', ['q' => $query]),
                'items' => $this->animals($query, $limit),
            ];
        }

        if (in_array('people', $want, true)) {
            $groups[] = [
                'key' => 'people',
                'label' => 'People',
                'more_url' => route('people.index', ['q' => $query]),
                'items' => $this->people($query, $limit),
            ];
        }

        if (in_array('enclosures', $want, true)) {
            $groups[] = [
                'key' => 'enclosures',
                'label' => 'Enclosures',
                'more_url' => route('enclosures.index', ['q' => $query]),
                'items' => $this->enclosures($query, $limit),
            ];
        }

        if (in_array('cites', $want, true) && $this->canViewCites($role)) {
            $groups[] = [
                'key' => 'cites',
                'label' => 'CITES register',
                'more_url' => route('compliance.cites.index', ['q' => $query]),
                'items' => $this->cites($query, $limit),
            ];
        }

        return array_values(array_filter($groups, fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * @return array{prefix: ?string, query: string}
     */
    public function parse(string $term): array
    {
        $term = trim($term);

        if (preg_match('/^(a|p|e|cites)\s*:\s*(.*)$/iu', $term, $matches) !== 1) {
            return ['prefix' => null, 'query' => $term];
        }

        $map = [
            'a' => 'animals',
            'p' => 'people',
            'e' => 'enclosures',
            'cites' => 'cites',
        ];

        $key = strtolower($matches[1]);

        return [
            'prefix' => $map[$key] ?? null,
            'query' => trim($matches[2]),
        ];
    }

    private function canViewCites(?UserRole $role): bool
    {
        return $role?->canViewCompliance() ?? false;
    }

    /**
     * @return list<array{type: string, title: string, subtitle: string, url: string}>
     */
    private function animals(string $term, int $limit): array
    {
        return Animal::query()
            ->search($term)
            ->orderByRaw('case when identifying_code = ? or cites = ? or dwa = ? then 0 else 1 end', [$term, $term, $term])
            ->orderBy('name')
            ->limit($limit)
            ->with('enclosure:id,name')
            ->get(['id', 'name', 'species', 'identifying_code', 'cites', 'cites_annex', 'dwa', 'location', 'enclosure_id', 'deceased_at'])
            ->map(fn (Animal $animal): array => [
                'type' => 'animal',
                'title' => $animal->name,
                'subtitle' => $this->join([
                    $animal->species,
                    $animal->identifying_code,
                    $animal->hasCitesListing() ? 'CITES '.$animal->citesSummary() : null,
                    $animal->hasDwaListing() ? 'DWA '.$animal->dwa : null,
                    $animal->location,
                    $animal->enclosure ? 'Enclosure '.$animal->enclosure->name : null,
                    $animal->deceased_at ? 'Deceased' : null,
                ]),
                'url' => route('animals.show', $animal),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, title: string, subtitle: string, url: string}>
     */
    private function people(string $term, int $limit): array
    {
        return Person::query()
            ->search($term)
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Person $person): array => [
                'type' => 'person',
                'title' => $person->name,
                'subtitle' => $this->join([
                    $person->categoryLabel(),
                    $person->email,
                    $person->phone,
                    $person->postcode,
                    $person->banned ? 'Banned' : null,
                ]),
                'url' => route('people.show', $person),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, title: string, subtitle: string, url: string}>
     */
    private function enclosures(string $term, int $limit): array
    {
        $like = '%'.$term.'%';

        return Enclosure::query()
            ->where(function ($query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('zone', 'like', $like);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Enclosure $enclosure): array => [
                'type' => 'enclosure',
                'title' => $enclosure->name,
                'subtitle' => $this->join([
                    $enclosure->zone,
                ]),
                'url' => route('enclosures.show', $enclosure),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, title: string, subtitle: string, url: string}>
     */
    private function cites(string $term, int $limit): array
    {
        $like = '%'.$term.'%';

        return Animal::query()
            ->where(function ($query): void {
                $query->where(function ($inner): void {
                    $inner->whereNotNull('cites')->where('cites', '!=', '');
                })->orWhere(function ($inner): void {
                    $inner->whereNotNull('cites_annex')->where('cites_annex', '!=', '');
                });
            })
            ->where(function ($query) use ($like): void {
                $query->where('cites', 'like', $like)
                    ->orWhere('cites_annex', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('species', 'like', $like)
                    ->orWhere('identifying_code', 'like', $like);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'species', 'cites', 'cites_annex', 'identifying_code'])
            ->map(fn (Animal $animal): array => [
                'type' => 'cites',
                'title' => $animal->name,
                'subtitle' => $this->join([
                    $animal->species,
                    $animal->hasCitesListing() ? 'CITES '.$animal->citesSummary() : null,
                    $animal->identifying_code,
                ]),
                'url' => route('animals.show', $animal),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string|null>  $parts
     */
    private function join(array $parts): string
    {
        return implode(' · ', array_filter($parts, fn (?string $part): bool => $part !== null && trim($part) !== ''));
    }
}
