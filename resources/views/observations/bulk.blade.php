@php
    use App\Enums\ObservationTypeKind;
@endphp
@extends('layouts.app')

@section('title', 'Daily observations · '.config('app.name'))

@section('content')
    <h1>Daily observations sheet</h1>
    <p class="hint">One row per animal, one column per observation type. Whole shelter by default — narrow by enclosure or location. Only ticked animals are saved.</p>

    <form method="get" action="{{ route('observations.bulk') }}" class="card bulk-obs-filters">
        <label for="enclosure_id">Enclosure</label>
        <select id="enclosure_id" name="enclosure_id">
            <option value="">— Whole shelter —</option>
            @foreach ($enclosures as $enclosure)
                <option value="{{ $enclosure->id }}" @selected((string) $enclosureId === (string) $enclosure->id)>{{ $enclosure->name }}</option>
            @endforeach
        </select>

        <label for="location">Or location (free text)</label>
        <input id="location" type="text" name="location" value="{{ $location }}" maxlength="255" placeholder="Matches animals in care at this location">

        <label for="filter_observed_on">Date</label>
        <input id="filter_observed_on" type="date" name="observed_on" value="{{ $observedOn }}">

        <p><button type="submit" class="button">Load sheet</button></p>
    </form>

    @if ($animals->isEmpty())
        <p class="hint">No animals in care match this filter.</p>
    @else
        <form method="post" action="{{ route('observations.bulk.store') }}" data-dirty-guard class="bulk-obs-form">
            @csrf
            <input type="hidden" name="enclosure_id" value="{{ $enclosureId }}">
            <input type="hidden" name="location" value="{{ $location }}">

            <label for="observed_on">Date for all entries</label>
            <input id="observed_on" type="date" name="observed_on" value="{{ $observedOn }}" required>

            <p class="bulk-obs-toolbar">
                <label class="check">
                    <input type="checkbox" id="bulk-obs-select-all" checked>
                    Select all
                </label>
                <span class="hint">{{ $animals->count() }} animals</span>
            </p>

            <div class="bulk-obs-scroll">
                <table class="bulk-obs-table">
                    <thead>
                        <tr>
                            <th>Record</th>
                            <th>Animal</th>
                            @foreach ($columnTypes as $type)
                                <th>{{ $type->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($animals as $animal)
                            @php
                                $rowTypes = \App\Models\ObservationType::activeForSpecies($animal->species);
                            @endphp
                            <tr>
                                <td>
                                    <label class="check">
                                        <input type="checkbox" class="bulk-obs-include" name="rows[{{ $animal->id }}][include]" value="1" checked>
                                        Include
                                    </label>
                                </td>
                                <td>
                                    <strong>{{ $animal->name }}</strong>
                                    <span class="hint">{{ $animal->species }}@if ($animal->enclosure) · {{ $animal->enclosure->name }}@endif</span>
                                </td>
                                @foreach ($columnTypes as $type)
                                    @php
                                        $key = $animal->id.'-'.$type->id;
                                        $prior = $existing[$key] ?? null;
                                    @endphp
                                    <td>
                                        @if ($rowTypes->contains('id', $type->id))
                                            @if ($type->usesSheetValues())
                                                <select name="rows[{{ $animal->id }}][types][{{ $type->id }}]" aria-label="{{ $type->name }} for {{ $animal->name }}">
                                                    <option value="">—</option>
                                                    @foreach ($type->sheetValueOptions() as $option)
                                                        <option value="{{ $option }}" @selected(($prior['value_text'] ?? '') === $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif ($type->kind === ObservationTypeKind::ValueList)
                                                <select name="rows[{{ $animal->id }}][types][{{ $type->id }}]" aria-label="{{ $type->name }} for {{ $animal->name }}">
                                                    <option value="">—</option>
                                                    @foreach ($type->lookupList?->activeValues ?? [] as $value)
                                                        <option value="{{ $value->id }}" @selected((string) ($prior['lookup_value_id'] ?? '') === (string) $value->id)>{{ $value->name }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="text" name="rows[{{ $animal->id }}][types][{{ $type->id }}]" maxlength="500" value="{{ $prior['value_text'] ?? '' }}" aria-label="{{ $type->name }} for {{ $animal->name }}">
                                            @endif
                                        @else
                                            <span class="hint">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p><button type="submit" class="button-primary">Save observations</button></p>
        </form>
    @endif

    <p><a href="{{ route('animals.index') }}">All animals</a></p>
@endsection

@push('scripts')
<script>
(function () {
    var selectAll = document.getElementById('bulk-obs-select-all');
    if (!selectAll) {
        return;
    }
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.bulk-obs-include').forEach(function (box) {
            box.checked = selectAll.checked;
        });
    });
})();
</script>
@endpush
