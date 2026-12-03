@extends('layouts.app')

@section('title', 'Preview animal import · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Preview animal import</h1>
            <p class="hint">Dry run against {{ $rowCount }} row(s). Nothing has been saved yet.</p>
        </div>
    </div>

    <p>
        Would create: <strong>{{ $result->created }}</strong>.
        Would skip: <strong>{{ $result->skippedCount }}</strong>.
        Errors: <strong>{{ count($result->errors) }}</strong>.
    </p>

    @if ($result->errors !== [])
        <div class="flash flash-error" role="alert">
            <p>Fix these errors (a failed import changes nothing):</p>
            <ul>
                @foreach ($result->errors as $error)
                    <li>Line {{ $error['line'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($result->skipped !== [])
        <details>
            <summary>Skipped rows ({{ $result->skippedCount }})</summary>
            <ul>
                @foreach (array_slice($result->skipped, 0, 50) as $skip)
                    <li>Line {{ $skip['line'] }}: {{ $skip['message'] }}@if (! empty($skip['code'])) ({{ $skip['code'] }})@endif</li>
                @endforeach
            </ul>
        </details>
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
        <a class="button" href="{{ route('admin.import.animals.map') }}">Back to mapping</a>
        @if (! $result->hasErrors())
            <form method="post" action="{{ route('admin.import.animals.commit') }}">
                @csrf
                <button type="submit" class="button button-primary">Import {{ $result->created }} animal(s)</button>
            </form>
        @endif
    </div>
@endsection
