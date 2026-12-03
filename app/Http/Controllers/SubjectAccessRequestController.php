<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Gdpr\SarDueDate;
use App\Gdpr\SubjectAccessExporter;
use App\Models\Person;
use App\Models\SubjectAccessRequest;
use App\Models\SubjectAccessWithhold;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubjectAccessRequestController extends Controller
{
    public function index(Person $person): View
    {
        $this->authorizeAdmin();

        return view('people.sar.index', [
            'person' => $person,
            'requests' => $person->subjectAccessRequests()->orderByDesc('id')->get(),
        ]);
    }

    public function create(Person $person): View
    {
        $this->authorizeAdmin();

        return view('people.sar.create', [
            'person' => $person,
        ]);
    }

    public function store(Request $request, Person $person): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'received_on' => ['required', 'date'],
            'id_requested_on' => ['nullable', 'date'],
            'id_received_on' => ['nullable', 'date'],
            'fee_paid_on' => ['nullable', 'date'],
        ]);

        $sar = new SubjectAccessRequest([
            ...$data,
            'person_id' => $person->id,
            'created_by' => $request->user()?->id,
            'due_on' => $data['received_on'],
        ]);
        $sar->due_on = SarDueDate::calculate($sar)->toDateString();
        $sar->save();

        return redirect()
            ->route('people.sar.show', [$person, $sar])
            ->with('status', 'Subject access request logged.');
    }

    public function show(Person $person, SubjectAccessRequest $sar, SubjectAccessExporter $exporter): View
    {
        $this->authorizeAdmin();
        abort_unless($sar->person_id === $person->id, 404);

        $sar->load('withholds');

        return view('people.sar.show', [
            'person' => $person,
            'sar' => $sar,
            'inventory' => $exporter->inventory($person),
            'withholdReasons' => SubjectAccessWithhold::REASONS,
            'canExtend' => $sar->canExtend(),
        ]);
    }

    public function update(Request $request, Person $person, SubjectAccessRequest $sar): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($sar->person_id === $person->id, 404);

        $data = $request->validate([
            'id_requested_on' => ['nullable', 'date'],
            'id_received_on' => ['nullable', 'date'],
            'fee_paid_on' => ['nullable', 'date'],
            'clarification_asked_on' => ['nullable', 'date'],
            'clarification_answered_on' => ['nullable', 'date'],
            'extension_months' => ['nullable', 'integer', 'in:1,2'],
            'extension_notice_on' => ['nullable', 'date'],
        ]);

        if (! empty($data['extension_months']) || ! empty($data['extension_notice_on'])) {
            abort_unless($sar->canExtend() || $sar->extension_notice_on !== null, 422, 'Extension is only allowed within the first month.');
        }

        $sar->fill($data);
        $sar->due_on = SarDueDate::calculate($sar)->toDateString();
        $sar->save();

        return back()->with('status', 'SAR log updated. Due date recalculated.');
    }

    public function storeWithhold(Request $request, Person $person, SubjectAccessRequest $sar): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($sar->person_id === $person->id, 404);

        $data = $request->validate([
            'item_key' => ['required', 'string', 'max:64'],
            'item_label' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'in:'.implode(',', array_keys(SubjectAccessWithhold::REASONS))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $sar->withholds()->updateOrCreate(
            ['item_key' => $data['item_key']],
            $data,
        );

        return back()->with('status', 'Withhold recorded.');
    }

    public function export(Person $person, SubjectAccessRequest $sar, SubjectAccessExporter $exporter): BinaryFileResponse
    {
        $this->authorizeAdmin();
        abort_unless($sar->person_id === $person->id, 404);

        $path = $exporter->buildZip($sar);

        return response()->download($path, 'subject-access-'.$person->id.'-'.$sar->id.'.zip');
    }

    private function authorizeAdmin(): void
    {
        $role = request()->user()?->role;
        abort_unless($role instanceof UserRole && $role->isAdmin(), 403);
    }
}
