@extends('layouts.app')

@section('title', $person->name.' · '.config('app.name'))

@section('content')
    <h1>{{ $person->name }}</h1>
    <p class="hint">{{ $person->categoryLabel() }}
        @if ($person->banned) · Banned @endif
        @if ($person->homechecked) · Homechecked @endif
    </p>

    <table>
        <tr><th>Category</th><td>{{ $person->categoryLabel() }}</td></tr>
        <tr><th>Email</th><td>{{ $person->email ?: '—' }}</td></tr>
        <tr><th>Phone</th><td>{{ $person->phone ?: '—' }}</td></tr>
        <tr><th>Address</th><td>
            @php
                $lines = array_filter([
                    $person->address_line1,
                    $person->address_line2,
                    $person->town_city,
                    $person->county,
                    $person->postcode,
                ]);
            @endphp
            {{ $lines ? implode(', ', $lines) : '—' }}
        </td></tr>
        <tr><th>Banned</th><td>{{ $person->banned ? 'Yes' : 'No' }}</td></tr>
        <tr><th>Homechecked</th><td>{{ $person->homechecked ? 'Yes' : 'No' }}</td></tr>
        <tr><th>Person flags</th><td>{{ $person->flagsLabel() !== '' ? $person->flagsLabel() : '—' }}</td></tr>
        <tr><th>Notes</th><td>{{ $person->notes ?: '—' }}</td></tr>
    </table>

    @php
        $customValues = $person->customFieldValues->keyBy('definition_id');
    @endphp
    @if (($customFieldDefinitions ?? collect())->isNotEmpty())
        <h2>Custom fields</h2>
        <table>
            @foreach ($customFieldDefinitions as $definition)
                <tr>
                    <th>{{ $definition->label }}</th>
                    <td>{{ $definition->displayValue($customValues->get($definition->id)?->value) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($person->isAnonymised())
        <p class="flash" role="status">This person was erased on {{ $person->anonymised_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.</p>
    @endif

    @if (($legalHolds ?? collect())->isNotEmpty())
        <h2>Legal holds</h2>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Reason</th>
                    <th>Name / address</th>
                    <th>Date</th>
                    <th>Keep until</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($legalHolds as $hold)
                    <tr>
                        <td>{{ $hold->hold_type }}</td>
                        <td>{{ $hold->reason }}</td>
                        <td>
                            @if ($hold->anonymised_at)
                                Anonymised
                            @else
                                {{ $hold->held_name }}@if ($hold->held_address)<br>{{ $hold->held_address }}@endif
                            @endif
                        </td>
                        <td>{{ $hold->held_on?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $hold->ends_on->format('d/m/Y') }}</td>
                        <td>{{ $hold->anonymised_at ? 'Released' : 'Active' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (auth()->user()?->role?->canManagePeople() && ! $person->isAnonymised() && ! $person->is_system)
        <p><a class="button" href="{{ route('people.edit', $person) }}">Edit</a></p>
    @endif

    @if (auth()->user()?->role?->isAdmin() && ! $person->is_system)
        <p><a class="button" href="{{ route('people.sar.index', $person) }}">Subject access requests</a></p>
    @endif

    @if (auth()->user()?->role?->isAdmin() && ! $person->isAnonymised() && ! $person->is_system)
        <p><a class="button" href="{{ route('people.erase.confirm', $person) }}">Erase or anonymise (UK GDPR)</a></p>
    @endif

    @if (auth()->user()?->role?->canViewFinance())
        @include('people._finance')
    @endif

    <h2>Documents</h2>
    @include('documents._list', ['documents' => $person->documents])
    @if (auth()->user()?->role?->canManageDocuments())
        <p><a class="button" href="{{ route('documents.create', ['person' => $person->id]) }}">Generate document</a></p>
    @endif
@endsection
