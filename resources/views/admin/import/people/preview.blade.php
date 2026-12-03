@extends('layouts.app')

@section('title', 'Preview people import · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Preview people import</h1>
            <p class="hint">Dry run against {{ $rowCount }} row(s). Nothing has been saved yet.</p>
        </div>
    </div>

    @if (session('error'))
        <p class="flash flash-error" role="alert">{{ session('error') }}</p>
    @endif

    <p>
        Would create: <strong>{{ $result->created }}</strong>.
        Would skip: <strong>{{ $result->skippedCount }}</strong>.
        Issues: <strong>{{ count($result->errors) }}</strong>.
    </p>

    @php
        $duplicates = array_values(array_filter($result->errors, fn ($e) => ! empty($e['duplicate'])));
        $hard = array_values(array_filter($result->errors, fn ($e) => empty($e['duplicate'])));
    @endphp

    @if ($hard !== [])
        <div class="flash flash-error" role="alert">
            <p>Hard errors (a failed import changes nothing):</p>
            <ul>
                @foreach ($hard as $error)
                    <li>Line {{ $error['line'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($duplicates !== [])
        <h2>Possible duplicates</h2>
        <p class="hint">These are not merged silently. Choose skip or create for each row.</p>
        <form method="post" action="{{ route('admin.import.people.decisions') }}" class="stack">
            @csrf
            <table>
                <thead>
                    <tr>
                        <th>Line</th>
                        <th>Matches</th>
                        <th>Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($duplicates as $error)
                        <tr>
                            <td>{{ $error['line'] }}</td>
                            <td>
                                @foreach ($error['matches'] ?? [] as $match)
                                    #{{ $match['id'] }} {{ $match['name'] }}
                                    @if ($match['email']) ({{ $match['email'] }}) @endif
                                    @if ($match['postcode']) {{ $match['postcode'] }} @endif
                                    <br>
                                @endforeach
                            </td>
                            <td>
                                <select name="decisions[{{ $error['line'] }}]" required>
                                    <option value="">— choose —</option>
                                    <option value="skip" @selected(($decisions[(string) $error['line']] ?? '') === 'skip')>Skip</option>
                                    <option value="create" @selected(($decisions[(string) $error['line']] ?? '') === 'create')>Create anyway</option>
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <button type="submit" class="button">Save decisions</button>
        </form>
    @endif

    <h2>Sample rows</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Line</th>
                    @foreach ($mapping as $field => $header)
                        <th>{{ $fields[$field] ?? $field }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($sample as $row)
                    <tr>
                        <td>{{ $row['_line'] ?? '' }}</td>
                        @foreach ($mapping as $field => $header)
                            <td>{{ $row[$header] ?? '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="page-actions">
        <a class="button" href="{{ route('admin.import.people.map') }}">Back to mapping</a>
        @if ($canCommit)
            <form method="post" action="{{ route('admin.import.people.commit') }}">
                @csrf
                <button type="submit" class="button button-primary">Import {{ $result->created }} person/people</button>
            </form>
        @endif
    </div>
@endsection
