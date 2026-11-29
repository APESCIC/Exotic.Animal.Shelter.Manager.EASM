@props([
    'current' => null,
    'required' => true,
    'field' => 'species',
    'label' => 'Species',
    'showBadges' => true,
])

@php
    $speciesOptions = $speciesOptions ?? \App\Support\SpeciesGuidance::optionsForForm($current);
    $currentSpecies = old($field, $current);
    $speciesNames = $speciesOptions->pluck('name')->all();
    $speciesIsListed = $currentSpecies !== null && $currentSpecies !== '' && in_array($currentSpecies, $speciesNames, true);
    $speciesPick = old('species_pick', $speciesIsListed ? $currentSpecies : ($currentSpecies ? '__other__' : ''));
    $speciesOther = old('species_other', $speciesIsListed ? '' : $currentSpecies);
    $speciesBadges = \App\Support\SpeciesGuidance::badgesForName($speciesIsListed ? $currentSpecies : null);
@endphp

<label for="species_pick">{{ $label }}</label>
<input type="search" id="species_filter" placeholder="Type to filter, e.g. pyth" autocomplete="off" aria-controls="species_pick">
<select id="species_pick" name="species_pick" @if ($required) required @endif data-species-picker>
    <option value="">— Choose species —</option>
    @foreach ($speciesOptions as $option)
        <option
            value="{{ $option['name'] }}"
            data-cites="{{ $option['cites'] }}"
            data-annex="{{ $option['annex'] }}"
            data-dwa="{{ $option['dwa'] }}"
            data-scientific="{{ $option['scientific_name'] }}"
            @selected($speciesPick === $option['name'])
        >
            {{ $option['name'] }}@if (! $option['active']) (retired)@endif
        </option>
    @endforeach
    <option value="__other__" @selected($speciesPick === '__other__')>Other (type in)</option>
</select>
<div id="species_other_wrap" @if ($speciesPick !== '__other__') hidden @endif>
    <label for="species_other">{{ $label }} (type in)</label>
    <input id="species_other" name="species_other" type="text" value="{{ $speciesOther }}" maxlength="255" placeholder="Common name if not on the list">
</div>
@if ($showBadges)
    <p id="species_guidance" class="species-guidance" aria-live="polite">
        <span class="species-badge" data-badge="cites">CITES: <strong>{{ $speciesBadges['cites'] }}</strong></span>
        <span class="species-badge" data-badge="annex">GB annex: <strong>{{ $speciesBadges['annex'] }}</strong></span>
        <span class="species-badge" data-badge="dwa">DWA: <strong>{{ $speciesBadges['dwa'] }}</strong></span>
    </p>
    <p class="hint">Guidance only. Not legal status.</p>
@endif
