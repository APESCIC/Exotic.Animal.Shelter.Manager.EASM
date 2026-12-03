@extends('layouts.app')

@section('title', 'Import people · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Import people from CSV</h1>
            <p class="hint">Upload an ASM-style people export. Possible duplicates are shown for a decision and are never merged silently. Only administrators can import.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('people.index') }}">Back to people</a>
        </div>
    </div>

    @if (session('error'))
        <p class="flash flash-error" role="alert">{{ session('error') }}</p>
    @endif

    @if (session('import_errors'))
        <div class="flash flash-error" role="alert">
            <ul>
                @foreach (session('import_errors') as $error)
                    <li>Line {{ $error['line'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('admin.import.people.upload') }}" enctype="multipart/form-data" class="stack">
        @csrf
        <label>
            CSV file
            <input type="file" name="csv" accept=".csv,text/csv" required>
        </label>
        @error('csv')
            <p class="field-error">{{ $message }}</p>
        @enderror
        <button type="submit" class="button button-primary">Upload and map columns</button>
    </form>
@endsection
