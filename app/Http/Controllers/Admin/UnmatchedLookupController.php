<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\LookupList;
use App\Models\LookupValue;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UnmatchedLookupController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.lookups.unmatched', [
            'groups' => [
                'species' => $this->unmatched('species', 'species'),
                'colour' => $this->unmatched('colour', 'colour'),
                'breed_type' => $this->unmatchedBreed(),
            ],
        ]);
    }

    /**
     * @return Collection<int, object{value: string, count: int}>
     */
    private function unmatched(string $listKey, string $column): Collection
    {
        $list = LookupList::key($listKey);
        $names = $list === null
            ? []
            : $list->values()->pluck('name')->map(fn (string $name): string => strtolower($name))->all();

        return Animal::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->select($column)
            ->selectRaw('count(*) as aggregate')
            ->groupBy($column)
            ->orderBy($column)
            ->get()
            ->filter(function ($row) use ($column, $names): bool {
                return ! in_array(strtolower((string) $row->{$column}), $names, true);
            })
            ->map(fn ($row): object => (object) [
                'value' => (string) $row->{$column},
                'count' => (int) $row->aggregate,
            ])
            ->values();
    }

    /**
     * @return Collection<int, object{value: string, count: int}>
     */
    private function unmatchedBreed(): Collection
    {
        $names = collect(['breed', 'breed_type'])
            ->map(fn (string $key): ?LookupList => LookupList::key($key))
            ->filter()
            ->flatMap(fn (LookupList $list) => $list->values()->pluck('name'))
            ->map(fn (string $name): string => strtolower($name))
            ->unique()
            ->all();

        return Animal::query()
            ->whereNotNull('breed_type')
            ->where('breed_type', '!=', '')
            ->select('breed_type')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('breed_type')
            ->orderBy('breed_type')
            ->get()
            ->filter(fn ($row): bool => ! in_array(strtolower((string) $row->breed_type), $names, true))
            ->map(fn ($row): object => (object) [
                'value' => (string) $row->breed_type,
                'count' => (int) $row->aggregate,
            ])
            ->values();
    }
}
