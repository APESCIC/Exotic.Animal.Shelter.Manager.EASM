@extends('layouts.app')

@section('title', 'Map animal CSV · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Map columns</h1>
            <p class="hint">{{ $rowCount }} data row(s) ready. Match each EASM field to a CSV column. ASM headers are suggested where recognised.</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.import.animals.map.store') }}" class="stack">
        @csrf
        <table>
            <thead>
                <tr>
                    <th>EASM field</th>
                    <th>CSV column</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fields as $field => $label)
                    <tr>
                        <td>
                            {{ $label }}
                            @if ($field === 'name')
                                <span class="hint">(required)</span>
                            @endif
                        </td>
                        <td>
                            <select name="map[{{ $field }}]">
                                <option value="">— skip —</option>
                                @foreach ($headers as $header)
                                    <option value="{{ $header }}" @selected(($mapping[$field] ?? '') === $header)>{{ $header }}</option>
                                @endforeach
                            </select>
                            @error('map.'.$field)
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="page-actions">
            <a class="button" href="{{ route('admin.import.animals.create') }}">Start over</a>
            <button type="submit" class="button button-primary">Preview import</button>
        </div>
    </form>
@endsection
