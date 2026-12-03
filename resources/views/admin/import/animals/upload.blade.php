@extends('layouts.app')

@section('title', 'Import animals · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Import animals from CSV</h1>
            <p class="hint">Upload an ASM-style animal export (or any CSV). You will map columns, preview, then import. Only administrators can import.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('animals.index') }}">Back to animals</a>
        </div>
    </div>

    @if (session('error'))
        <p class="flash flash-error" role="alert">{{ session('error') }}</p>
    @endif

    @if (session('import_errors'))
        <div class="flash flash-error" role="alert">
            <p>Row errors:</p>
            <ul>
                @foreach (session('import_errors') as $error)
                    <li>Line {{ $error['line'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('admin.import.animals.upload') }}" enctype="multipart/form-data" class="stack">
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
