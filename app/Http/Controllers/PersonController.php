<?php

namespace App\Http\Controllers;

use App\Enums\CustomFieldEntity;
use App\Enums\PersonCategory;
use App\Enums\UserRole;
use App\Gdpr\PersonEraser;
use App\Http\Requests\StorePersonRequest;
use App\Http\Requests\UpdatePersonRequest;
use App\Models\Person;
use App\Models\PersonLegalHold;
use App\Services\CustomFieldSync;
use App\Support\LookupField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function __construct(private CustomFieldSync $customFields) {}

    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $category = $request->string('category')->toString();
        $bannedOnly = $request->boolean('banned');
        $personFlag = $request->string('person_flag')->toString();

        $people = Person::query()
            ->search($q !== '' ? $q : null)
            ->ofCategory($category !== '' ? $category : null)
            ->withPersonFlag($personFlag !== '' ? $personFlag : null)
            ->bannedOnly($bannedOnly)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('people.index', [
            'people' => $people,
            'categories' => PersonCategory::cases(),
            'q' => $q,
            'category' => $category,
            'bannedOnly' => $bannedOnly,
            'personFlag' => $personFlag,
            'personFlagOptions' => LookupField::options('person_flags'),
        ]);
    }

    public function create(): View
    {
        $this->authorizeManage();

        return view('people.create', [
            'person' => new Person(['category' => PersonCategory::Adopter]),
            'personFlagOptions' => LookupField::options('person_flags'),
            'customFieldDefinitions' => $this->customFields->formDefinitions(CustomFieldEntity::Person, newRecord: true),
        ]);
    }

    public function store(StorePersonRequest $request): RedirectResponse
    {
        $person = Person::query()->create($this->validatedPersonData($request));
        $this->customFields->syncForPerson($request, $person);

        return redirect()
            ->route('people.show', $person)
            ->with('status', 'Contact created.');
    }

    public function show(Person $person): View
    {
        $person->load('customFieldValues');

        $legalHolds = PersonLegalHold::query()
            ->where('person_id', $person->id)
            ->orderBy('ends_on')
            ->get();

        return view('people.show', [
            'person' => $person,
            'legalHolds' => $legalHolds,
            'customFieldDefinitions' => $this->customFields->overviewDefinitions(
                CustomFieldEntity::Person,
                $person->customFieldValues->pluck('definition_id'),
            ),
        ]);
    }

    public function confirmErase(Person $person, PersonEraser $eraser): View
    {
        $this->authorizeAdmin();
        abort_if($person->is_system || $person->isAnonymised(), 404);

        return view('people.erase', [
            'person' => $person,
            'holds' => $eraser->previewHolds($person),
        ]);
    }

    public function erase(Person $person, PersonEraser $eraser): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_if($person->is_system || $person->isAnonymised(), 404);

        $eraser->erase($person);

        return redirect()
            ->route('people.show', $person)
            ->with('status', 'Person erased. Legal holds keep name, address and date where required.');
    }

    public function edit(Person $person): View
    {
        $this->authorizeManage();

        $person->load('customFieldValues');

        return view('people.edit', [
            'person' => $person,
            'personFlagOptions' => LookupField::options('person_flags', $person->flags),
            'customFieldDefinitions' => $this->customFields->formDefinitions(CustomFieldEntity::Person, newRecord: false),
        ]);
    }

    public function update(UpdatePersonRequest $request, Person $person): RedirectResponse
    {
        $person->update($this->validatedPersonData($request));
        $this->customFields->syncForPerson($request, $person);

        return redirect()
            ->route('people.show', $person)
            ->with('status', 'Contact updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPersonData(StorePersonRequest $request): array
    {
        $data = $request->safe()->except(['custom_fields']);
        $data['banned'] = $request->boolean('banned');
        $data['homechecked'] = $request->boolean('homechecked');
        $data['flags'] = array_values($request->input('flags', []) ?: []);

        $category = $data['category'] ?? null;
        $isCustom = $category === PersonCategory::Custom
            || $category === PersonCategory::Custom->value;

        if (! $isCustom) {
            $data['category_custom'] = null;
        }

        return $data;
    }

    private function authorizeManage(): void
    {
        abort_unless($this->requestUserCanManage(), 403);
    }

    private function authorizeAdmin(): void
    {
        $role = request()->user()?->role;
        abort_unless($role instanceof UserRole && $role->isAdmin(), 403);
    }

    private function requestUserCanManage(): bool
    {
        $role = request()->user()?->role;

        return $role !== null && $role->canManagePeople();
    }
}
