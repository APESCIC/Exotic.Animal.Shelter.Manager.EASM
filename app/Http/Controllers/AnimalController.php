<?php

namespace App\Http\Controllers;

use App\Enums\AnimalListFilter;
use App\Enums\AnimalSex;
use App\Enums\AnimalTab;
use App\Enums\CustomFieldEntity;
use App\Enums\ShelterGroup;
use App\Enums\ShelterViewMode;
use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateAnimalRequest;
use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\CustomFieldDefinition;
use App\Models\Enclosure;
use App\Models\ObservationType;
use App\Services\CustomFieldSync;
use App\Services\ShelterView;
use App\Support\BreedGuidance;
use App\Support\LookupField;
use App\Support\SpeciesGuidance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnimalController extends Controller
{
    public function __construct(
        private CustomFieldSync $customFields,
        private ShelterView $shelterView,
    ) {}

    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $location = $request->string('location')->toString();
        $filter = AnimalListFilter::tryFrom($request->string('filter')->toString());
        $diet = $request->string('diet')->toString();

        $query = Animal::query()
            ->with(['latestMovement', 'enclosure'])
            ->search($q !== '' ? $q : null)
            ->atLocation($location !== '' ? $location : null)
            ->withCurrentDiet($diet);

        if ($filter !== null) {
            $filter->apply($query);
        }

        $animals = $query
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $locations = Animal::query()
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        return view('animals.index', [
            'animals' => $animals,
            'locations' => $locations,
            'dietOptions' => LookupField::options('diet'),
            'q' => $q,
            'location' => $location,
            'diet' => $diet,
            'filter' => $filter,
        ]);
    }

    public function shelter(Request $request): View
    {
        $group = ShelterGroup::fromRequest($request->string('group')->toString());
        $viewMode = ShelterViewMode::fromRequest($request->string('view')->toString());

        return view('animals.shelter', $this->shelterView->build($group, $viewMode));
    }

    public function create(): View
    {
        $this->authorizeManage();

        $animal = new Animal(['sex' => AnimalSex::Unknown]);

        return view('animals.create', [
            'animal' => $animal,
            'enclosures' => $this->enclosureOptions(),
            'lookupOptions' => $this->lookupOptionsFor($animal),
            'speciesOptions' => SpeciesGuidance::optionsForForm($animal->species),
            'breedOptions' => BreedGuidance::optionsForSpecies($animal->species, $animal->breed_type),
            'breedCatalog' => BreedGuidance::catalog(),
            'customFieldDefinitions' => $this->customFields->formDefinitions(CustomFieldEntity::Animal, newRecord: true),
        ]);
    }

    public function store(StoreAnimalRequest $request): RedirectResponse
    {
        $data = $this->validatedAnimalData($request);

        if ($request->hasFile('primary_photo')) {
            $data['primary_photo_path'] = $request->file('primary_photo')->store('animals', 'public');
        }

        $animal = Animal::query()->create($data);
        $this->customFields->syncForAnimal($request, $animal, $data['species'] ?? null);

        return $this->withCapacityWarning(
            redirect()->route('animals.show', $animal)->with('status', 'Animal record created.'),
            $animal,
        );
    }

    public function show(Animal $animal, ?string $tab = null): View
    {
        $activeTab = AnimalTab::from($tab ?? AnimalTab::Overview->value);

        $animal->load(['latestMovement', ...$activeTab->relations()]);
        $animal->loadCount(array_values(array_filter(
            array_map(fn (AnimalTab $t): ?string => $t->countedRelation(), AnimalTab::cases()),
        )));

        $observationTypeFilters = collect();
        if ($activeTab === AnimalTab::Log) {
            $typeFilter = request()->integer('observation_type') ?: null;
            $query = $animal->observations()
                ->with(['user', 'observationType', 'lookupValue'])
                ->orderByDesc('observed_on')
                ->orderByDesc('id');
            if ($typeFilter !== null) {
                $query->where('observation_type_id', $typeFilter)
                    ->whereDate('observed_on', '>=', now()->subDays(30));
            }
            $animal->setRelation('observations', $query->get());
            $observationTypeFilters = ObservationType::query()->active()->ordered()->get();
        }

        return view('animals.show', [
            'animal' => $animal,
            'activeTab' => $activeTab,
            'tabs' => AnimalTab::cases(),
            'observationTypeFilters' => $observationTypeFilters,
            'customFieldDefinitions' => $activeTab === AnimalTab::Overview
                ? $this->customFields->overviewDefinitions(
                    CustomFieldEntity::Animal,
                    $animal->customFieldValues->pluck('definition_id'),
                    $animal->species,
                )
                : collect(),
            'auditEntries' => $activeTab === AnimalTab::Audit
                ? AuditLog::forAnimalRecord($animal)->with('user')->limit(200)->get()
                : collect(),
        ]);
    }

    public function edit(Animal $animal): View
    {
        $this->authorizeManage();

        $animal->load('customFieldValues');

        return view('animals.edit', [
            'animal' => $animal,
            'enclosures' => $this->enclosureOptions($animal->enclosure_id),
            'lookupOptions' => $this->lookupOptionsFor($animal),
            'speciesOptions' => SpeciesGuidance::optionsForForm($animal->species),
            'breedOptions' => BreedGuidance::optionsForSpecies($animal->species, $animal->breed_type),
            'breedCatalog' => BreedGuidance::catalog(),
            'customFieldDefinitions' => $this->customFields->formDefinitions(CustomFieldEntity::Animal, newRecord: false)
                ->filter(fn (CustomFieldDefinition $definition): bool => $definition->appliesToSpecies($animal->species))
                ->values(),
        ]);
    }

    public function update(UpdateAnimalRequest $request, Animal $animal): RedirectResponse
    {
        $data = $this->validatedAnimalData($request);

        if ($request->hasFile('primary_photo')) {
            if ($animal->primary_photo_path) {
                Storage::disk('public')->delete($animal->primary_photo_path);
            }
            $data['primary_photo_path'] = $request->file('primary_photo')->store('animals', 'public');
        }

        $animal->update($data);
        $this->customFields->syncForAnimal($request, $animal, $data['species'] ?? $animal->species);

        return $this->withCapacityWarning(
            redirect()->route('animals.show', $animal)->with('status', 'Animal record updated.'),
            $animal,
        );
    }

    /**
     * Capacity is advisory: staff may need to over-fill an enclosure in an emergency intake.
     */
    private function withCapacityWarning(RedirectResponse $response, Animal $animal): RedirectResponse
    {
        $enclosure = $animal->enclosure()->first();

        if ($enclosure === null || ! $enclosure->isOverCapacity()) {
            return $response;
        }

        return $response->with(
            'warning',
            "{$enclosure->name} is over capacity: {$enclosure->occupancyLabel()} animals.",
        );
    }

    /**
     * @return Collection<int, Enclosure>
     */
    private function enclosureOptions(?int $currentId = null): Collection
    {
        return Enclosure::query()
            ->withCount('occupants')
            ->where(fn ($query) => $query->active()->when($currentId !== null, fn ($inner) => $inner->orWhere('id', $currentId)))
            ->ordered()
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAnimalData(StoreAnimalRequest $request): array
    {
        $data = $request->safe()->except(['primary_photo', 'custom_fields', 'species_pick', 'species_other']);
        $data['non_shelter'] = $request->boolean('non_shelter');
        $data['is_adoptable'] = $request->boolean('is_adoptable');
        $data['cites_exempt_annex_x'] = $request->boolean('cites_exempt_annex_x');
        $data['flags'] = array_values($request->input('flags', []) ?: []);

        return $data;
    }

    /**
     * @return array<string, \Illuminate\Support\Collection<int, LookupValue>>
     */
    private function lookupOptionsFor(Animal $animal): array
    {
        return [
            'colour' => LookupField::options('colour', $animal->colour),
            'breed_type' => LookupField::options('breed_type', $animal->breed_type),
            'entry_reason' => LookupField::options('entry_reason', $animal->entry_reason),
            'death_reason' => LookupField::options('death_reason', $animal->death_reason),
            'flags' => LookupField::options('flags', $animal->flags),
            'body_covering' => LookupField::options('body_covering', $animal->body_covering),
        ];
    }

    private function authorizeManage(): void
    {
        abort_unless($this->requestUserCanManage(), 403);
    }

    private function requestUserCanManage(): bool
    {
        $role = request()->user()?->role;

        return $role !== null && $role->canManageAnimals();
    }
}
