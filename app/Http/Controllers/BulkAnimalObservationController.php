<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBulkAnimalObservationRequest;
use App\Models\Animal;
use App\Models\AnimalObservation;
use App\Models\Enclosure;
use App\Models\ObservationType;
use App\Services\ObservationConcernSync;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\View\View;

class BulkAnimalObservationController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorizeRecord();

        $enclosureId = $request->filled('enclosure_id') ? (int) $request->input('enclosure_id') : null;
        $location = trim((string) $request->input('location', ''));
        $observedOn = old('observed_on', $request->input('observed_on', now()->toDateString()));

        $animals = $this->animalsFor($enclosureId, $location);
        $columnTypes = ObservationType::query()
            ->active()
            ->ordered()
            ->with('lookupList.activeValues')
            ->get();

        $existing = $this->existingValues($animals, $columnTypes, (string) $observedOn);

        return view('observations.bulk', [
            'enclosures' => Enclosure::query()->where('active', true)->ordered()->get(),
            'enclosureId' => $enclosureId,
            'location' => $location,
            'animals' => $animals,
            'columnTypes' => $columnTypes,
            'observedOn' => $observedOn,
            'existing' => $existing,
        ]);
    }

    public function store(StoreBulkAnimalObservationRequest $request, ObservationConcernSync $concerns): RedirectResponse
    {
        $userId = $request->user()?->id;
        $observedOn = $request->validated('observed_on');
        $saved = 0;

        foreach ($request->resolvedEntries() as $entry) {
            $observation = AnimalObservation::query()
                ->where('animal_id', $entry['animal']->id)
                ->where('observation_type_id', $entry['type']->id)
                ->whereDate('observed_on', $observedOn)
                ->first();

            if ($observation === null) {
                $observation = AnimalObservation::query()->create([
                    'animal_id' => $entry['animal']->id,
                    'observation_type_id' => $entry['type']->id,
                    'lookup_value_id' => $entry['lookup_value_id'],
                    'value_text' => $entry['value_text'],
                    'observed_on' => $observedOn,
                    'user_id' => $userId,
                ]);
            } else {
                $observation->update([
                    'lookup_value_id' => $entry['lookup_value_id'],
                    'value_text' => $entry['value_text'],
                    'user_id' => $userId,
                ]);
            }

            $observation->setRelation('observationType', $entry['type']);
            $observation->setRelation('animal', $entry['animal']);
            $concerns->sync($observation, $userId);
            $saved++;
        }

        return redirect()
            ->route('observations.bulk', array_filter([
                'enclosure_id' => $request->input('enclosure_id'),
                'location' => $request->input('location'),
                'observed_on' => $observedOn,
            ], static fn ($value) => $value !== null && $value !== ''))
            ->with('status', $saved === 0
                ? 'No observations were saved — tick animals and enter at least one value.'
                : ($saved === 1 ? 'One observation saved.' : $saved.' observations saved.'));
    }

    /**
     * @return Collection<int, Animal>
     */
    private function animalsFor(?int $enclosureId, string $location)
    {
        $query = Animal::query()->inCare()->orderBy('name');

        if ($enclosureId !== null) {
            $query->where('enclosure_id', $enclosureId);
        } elseif ($location !== '') {
            $query->atLocation($location);
        }

        $animals = $query->get();
        $animals->load('enclosure');

        return $animals;
    }

    /**
     * @param  Collection<int, Animal>  $animals
     * @param  Collection<int, ObservationType>  $types
     * @return SupportCollection<string, array{lookup_value_id: ?int, value_text: ?string}>
     */
    private function existingValues(Collection $animals, Collection $types, string $observedOn): SupportCollection
    {
        if ($animals->isEmpty() || $types->isEmpty()) {
            return collect();
        }

        return AnimalObservation::query()
            ->whereIn('animal_id', $animals->modelKeys())
            ->whereIn('observation_type_id', $types->modelKeys())
            ->whereDate('observed_on', $observedOn)
            ->get()
            ->keyBy(fn (AnimalObservation $observation): string => $observation->animal_id.'-'.$observation->observation_type_id)
            ->map(fn (AnimalObservation $observation): array => [
                'lookup_value_id' => $observation->lookup_value_id,
                'value_text' => $observation->value_text,
            ]);
    }

    private function authorizeRecord(): void
    {
        $role = request()->user()?->role;

        abort_unless($role !== null && $role->canRecordObservations(), 403);
    }
}
