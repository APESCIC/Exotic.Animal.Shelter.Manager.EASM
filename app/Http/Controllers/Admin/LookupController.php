<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomFieldType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLookupListRequest;
use App\Http\Requests\StoreLookupValueRequest;
use App\Http\Requests\UpdateLookupListRequest;
use App\Http\Requests\UpdateLookupValueRequest;
use App\Models\Animal;
use App\Models\Person;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\LookupList;
use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LookupController extends Controller
{
    public function index(): View
    {
        $lists = LookupList::query()
            ->withCount('values')
            ->orderBy('name')
            ->get();

        return view('admin.lookups.index', [
            'lists' => $lists,
        ]);
    }

    public function createList(): View
    {
        return view('admin.lookups.lists.create', [
            'list' => new LookupList(['active' => true]),
        ]);
    }

    public function storeList(StoreLookupListRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['key', 'name', 'description']);
        $data['active'] = $request->boolean('active', true);

        $list = LookupList::query()->create($data);

        return redirect()
            ->route('admin.lookups.show', $list)
            ->with('status', 'Lookup list created. You can add values next.');
    }

    public function editList(LookupList $lookupList): View
    {
        return view('admin.lookups.lists.edit', [
            'list' => $lookupList,
        ]);
    }

    public function updateList(UpdateLookupListRequest $request, LookupList $lookupList): RedirectResponse
    {
        $data = $request->safe()->only(['key', 'name', 'description']);
        $data['active'] = $request->boolean('active');

        $lookupList->update($data);

        return redirect()
            ->route('admin.lookups.index')
            ->with('status', 'Lookup list updated.');
    }

    public function show(LookupList $lookupList): View
    {
        $values = $lookupList->values()->ordered()->get();

        return view('admin.lookups.show', [
            'list' => $lookupList,
            'values' => $values,
        ]);
    }

    public function create(LookupList $lookupList): View
    {
        return view('admin.lookups.create', [
            'list' => $lookupList,
            'value' => new LookupValue([
                'sort_order' => 0,
                'active' => true,
            ]),
            'speciesAttribute' => new SpeciesAttribute(['checked_on' => '2026-11-23']),
        ]);
    }

    public function store(StoreLookupValueRequest $request, LookupList $lookupList): RedirectResponse
    {
        $value = $lookupList->values()->create($this->validatedData($request));
        $this->syncSpeciesAttributes($request, $lookupList, $value);

        return redirect()
            ->route('admin.lookups.show', $lookupList)
            ->with('status', 'Lookup value added.');
    }

    public function edit(LookupList $lookupList, LookupValue $lookupValue): View
    {
        $this->ensureValueBelongsToList($lookupList, $lookupValue);

        $lookupValue->loadMissing('speciesAttribute');

        return view('admin.lookups.edit', [
            'list' => $lookupList,
            'value' => $lookupValue,
            'speciesAttribute' => $lookupValue->speciesAttribute ?? new SpeciesAttribute(['checked_on' => '2026-11-23']),
        ]);
    }

    public function update(
        UpdateLookupValueRequest $request,
        LookupList $lookupList,
        LookupValue $lookupValue,
    ): RedirectResponse {
        $this->ensureValueBelongsToList($lookupList, $lookupValue);

        $data = $this->validatedData($request);
        $oldName = $lookupValue->name;
        $lookupValue->update($data);
        $this->syncSpeciesAttributes($request, $lookupList, $lookupValue);

        if ($oldName !== $lookupValue->name) {
            $this->propagateRename($lookupList, $oldName, $lookupValue->name);
        }

        return redirect()
            ->route('admin.lookups.show', $lookupList)
            ->with('status', 'Lookup value updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(StoreLookupValueRequest|UpdateLookupValueRequest $request): array
    {
        $data = $request->safe()->only(['name', 'description', 'sort_order', 'active']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['active'] = $request->boolean('active');

        return $data;
    }

    private function ensureValueBelongsToList(LookupList $list, LookupValue $value): void
    {
        abort_unless($value->lookup_list_id === $list->id, 404);
    }

    private function syncSpeciesAttributes(
        StoreLookupValueRequest|UpdateLookupValueRequest $request,
        LookupList $list,
        LookupValue $value,
    ): void {
        if ($list->key !== 'species') {
            return;
        }

        $data = $request->safe()->only([
            'scientific_name',
            'taxonomic_group',
            'cites_appendix',
            'dwa_listed',
            'gb_wtr_annex',
            'notes',
            'checked_on',
        ]);

        $scientific = trim((string) ($data['scientific_name'] ?? ''));
        if ($scientific === '') {
            $value->speciesAttribute()?->delete();

            return;
        }

        SpeciesAttribute::query()->updateOrCreate(
            ['lookup_value_id' => $value->id],
            [
                'scientific_name' => $scientific,
                'taxonomic_group' => $this->nullableString($data['taxonomic_group'] ?? null),
                'cites_appendix' => $this->nullableString($data['cites_appendix'] ?? null),
                'dwa_listed' => $this->nullableString($data['dwa_listed'] ?? null),
                'gb_wtr_annex' => $this->nullableString($data['gb_wtr_annex'] ?? null),
                'notes' => $this->nullableString($data['notes'] ?? null),
                'checked_on' => $data['checked_on'] ?: null,
            ],
        );
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Animal form fields and custom-field values store lookup names as text.
     * Keep them in sync when an admin renames a value.
     */
    private function propagateRename(LookupList $list, string $oldName, string $newName): void
    {
        $animalColumnByList = [
            'colour' => 'colour',
            'breed_type' => 'breed_type',
            'breed' => 'breed_type',
            'entry_reason' => 'entry_reason',
            'death_reason' => 'death_reason',
            'species' => 'species',
            'body_covering' => 'body_covering',
        ];
        if (isset($animalColumnByList[$list->key])) {
            $column = $animalColumnByList[$list->key];
            Animal::query()
                ->where($column, $oldName)
                ->update([$column => $newName]);
        }

        if ($list->key === 'flags') {
            Animal::query()
                ->whereNotNull('flags')
                ->orderBy('id')
                ->each(function (Animal $animal) use ($oldName, $newName): void {
                    $flags = $animal->flags;
                    if (! is_array($flags) || ! in_array($oldName, $flags, true)) {
                        return;
                    }
                    $animal->flags = array_values(array_map(
                        static fn (string $flag): string => $flag === $oldName ? $newName : $flag,
                        $flags,
                    ));
                    $animal->save();
                });
        }

        if ($list->key === 'person_flags') {
            Person::query()
                ->whereNotNull('flags')
                ->orderBy('id')
                ->each(function (Person $person) use ($oldName, $newName): void {
                    $flags = $person->flags;
                    if (! is_array($flags) || ! in_array($oldName, $flags, true)) {
                        return;
                    }
                    $person->flags = array_values(array_map(
                        static fn (string $flag): string => $flag === $oldName ? $newName : $flag,
                        $flags,
                    ));
                    $person->save();
                });
        }

        CustomFieldDefinition::query()
            ->where('lookup_list_id', $list->id)
            ->each(function (CustomFieldDefinition $definition) use ($oldName, $newName): void {
                $definition->values()
                    ->where('value', $oldName)
                    ->update(['value' => $newName]);

                if ($definition->type === CustomFieldType::MultiLookup) {
                    $definition->values()
                        ->where('value', 'like', '%'.$oldName.'%')
                        ->orderBy('id')
                        ->each(function (CustomFieldValue $row) use ($oldName, $newName): void {
                            $names = $row->definition->decodedMultiLookup($row->value);
                            if (! in_array($oldName, $names, true)) {
                                return;
                            }
                            $names = array_map(
                                static fn (string $name): string => $name === $oldName ? $newName : $name,
                                $names,
                            );
                            $row->update(['value' => json_encode(array_values($names), JSON_UNESCAPED_UNICODE)]);
                        });
                }
            });
    }
}
