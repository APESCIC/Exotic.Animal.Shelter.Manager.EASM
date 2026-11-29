@extends('layouts.app')

@section('title', 'Unmatched lookup values · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Unmatched lookup values</h1>
            <p class="hint">Free-text values on animal records that do not match a lookup list name. They were kept as Other; nothing was deleted.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('admin.lookups.index') }}">Back to lookups</a>
        </div>
    </div>

    @foreach ($groups as $key => $rows)
        <section class="panel">
            <h2>{{ str_replace('_', ' ', ucfirst($key)) }}</h2>
            @if ($rows->isEmpty())
                <p class="hint">None — every value matches the list.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Value</th>
                            <th>Animals</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row->value }}</td>
                                <td>{{ $row->count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach
@endsection
