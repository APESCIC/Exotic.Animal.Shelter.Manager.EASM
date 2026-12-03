@extends('layouts.app')

@section('title', 'Subject access · '.$person->name)

@section('content')
    <div class="page-header">
        <div>
            <h1>Subject access requests</h1>
            <p class="hint">For {{ $person->name }}. One-month deadline with pauses and optional extension (UK GDPR).</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('people.show', $person) }}">Back</a>
            <a class="button button-primary" href="{{ route('people.sar.create', $person) }}">Log new request</a>
        </div>
    </div>

    @if ($requests->isEmpty())
        <p class="hint">No subject access requests yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Received</th>
                    <th>Due</th>
                    <th>Sent</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requests as $sar)
                    <tr>
                        <td>#{{ $sar->id }}</td>
                        <td>{{ $sar->received_on?->format('d/m/Y') }}</td>
                        <td>{{ $sar->due_on?->format('d/m/Y') }}</td>
                        <td>{{ $sar->sent_on?->format('d/m/Y') ?? '—' }}</td>
                        <td><a href="{{ route('people.sar.show', [$person, $sar]) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
