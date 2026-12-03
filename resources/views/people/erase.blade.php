@extends('layouts.app')

@section('title', 'Erase '.$person->name.' · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Erase or anonymise</h1>
            <p class="hint">This removes personal fields from <strong>{{ $person->name }}</strong>. Animal movements stay linked to “Anonymised person”. Legal holds keep name, address and date where the law or APES policy requires it.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('people.show', $person) }}">Cancel</a>
        </div>
    </div>

    @if (count($holds) > 0)
        <h2>Legal holds that will be kept</h2>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Reason</th>
                    <th>Name / address kept</th>
                    <th>Date</th>
                    <th>Keep until</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($holds as $hold)
                    <tr>
                        <td>{{ $hold->hold_type }}</td>
                        <td>{{ $hold->reason }}</td>
                        <td>{{ $hold->held_name }}@if ($hold->held_address)<br>{{ $hold->held_address }}@endif</td>
                        <td>{{ $hold->held_on?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $hold->ends_on->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="hint">No legal holds apply. Contact details, applications, waiting-list data, notes and flags will be erased.</p>
    @endif

    <form method="post" action="{{ route('people.erase', $person) }}" class="stack" onsubmit="return confirm('Erase this person permanently? This cannot be undone.');">
        @csrf
        <button type="submit" class="button button-danger">Confirm erasure</button>
    </form>
@endsection
