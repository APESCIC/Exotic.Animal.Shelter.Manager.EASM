@php
    $dateValue = function ($value): string {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('Y-m-d');
        }

        return (string) ($value ?? '');
    };
@endphp

<label for="name">Diet</label>
<select id="name" name="name" required>
    <option value="">— Choose diet —</option>
    @foreach (($dietOptions ?? collect()) as $option)
        <option value="{{ $option->name }}" @selected(old('name', $diet->name) === $option->name)>
            {{ $option->name }}@if (! $option->active) (retired)@endif
        </option>
    @endforeach
</select>

<label for="details">Details</label>
<textarea id="details" name="details" maxlength="5000">{{ old('details', $diet->details) }}</textarea>

<label for="started_on">Started</label>
<input id="started_on" type="date" name="started_on" value="{{ old('started_on', $dateValue($diet->started_on)) }}">

<label for="ended_on">Ended</label>
<input id="ended_on" type="date" name="ended_on" value="{{ old('ended_on', $dateValue($diet->ended_on)) }}">

<label for="notes">Notes</label>
<textarea id="notes" name="notes" maxlength="5000">{{ old('notes', $diet->notes) }}</textarea>
