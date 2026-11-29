@php
    use App\Enums\AnimalSex;
    use App\Enums\CitesAnnex;
    use App\Enums\WildlifeSource;
    use App\Support\SpeciesGuidance;
    use App\Support\WildlifeTrade;
    $showWildlife = WildlifeTrade::speciesHasWildlifeListingByName(old('species', $animal->species));
@endphp

<fieldset>
    <legend>Identity</legend>
    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="{{ old('name', $animal->name) }}" required>

    @php
        $speciesOptions = $speciesOptions ?? collect();
        $currentSpecies = old('species', $animal->species);
        $speciesNames = $speciesOptions->pluck('name')->all();
        $speciesIsListed = $currentSpecies !== null && $currentSpecies !== '' && in_array($currentSpecies, $speciesNames, true);
        $speciesPick = old('species_pick', $speciesIsListed ? $currentSpecies : ($currentSpecies ? '__other__' : ''));
        $speciesOther = old('species_other', $speciesIsListed ? '' : $currentSpecies);
        $speciesBadges = \App\Support\SpeciesGuidance::badgesForName($speciesIsListed ? $currentSpecies : null);
    @endphp
    <label for="species_pick">Species</label>
    <input type="search" id="species_filter" placeholder="Type to filter, e.g. pyth" autocomplete="off" aria-controls="species_pick">
    <select id="species_pick" name="species_pick" required data-species-picker>
        <option value="">— Choose species —</option>
        @foreach ($speciesOptions as $option)
            <option
                value="{{ $option['name'] }}"
                data-cites="{{ $option['cites'] }}"
                data-annex="{{ $option['annex'] }}"
                data-dwa="{{ $option['dwa'] }}"
                data-default-annex="{{ $option['default_annex'] ?? '' }}"
                data-split-annex="{{ $option['split_annex'] ?? '' }}"
                data-wildlife-listing="{{ ! empty($option['wildlife_listing']) ? '1' : '0' }}"
                data-scientific="{{ $option['scientific_name'] }}"
                @selected($speciesPick === $option['name'])
            >
                {{ $option['name'] }}@if (! $option['active']) (retired)@endif
            </option>
        @endforeach
        <option value="__other__" @selected($speciesPick === '__other__')>Other (type in)</option>
    </select>
    <div id="species_other_wrap" @if ($speciesPick !== '__other__') hidden @endif>
        <label for="species_other">Species (type in)</label>
        <input id="species_other" name="species_other" type="text" value="{{ $speciesOther }}" maxlength="255" placeholder="Common name if not on the list">
    </div>
    <p id="species_guidance" class="species-guidance" aria-live="polite">
        <span class="species-badge" data-badge="cites">CITES: <strong>{{ $speciesBadges['cites'] }}</strong></span>
        <span class="species-badge" data-badge="annex">GB annex: <strong>{{ $speciesBadges['annex'] }}</strong></span>
        <span class="species-badge" data-badge="dwa">DWA: <strong>{{ $speciesBadges['dwa'] }}</strong></span>
    </p>
    <p class="hint">Guidance only (checked 23/11/2026). Not legal status. Sources: docs/legal-checks.md.</p>

    <label for="breed_type">Breed / morph</label>
    <select id="breed_type" name="breed_type" data-breed-picker>
        <option value="">— Not set —</option>
        @foreach (($breedOptions ?? ($lookupOptions['breed_type'] ?? collect())) as $option)
            <option
                value="{{ $option->name }}"
                data-species-id="{{ $option->applies_to_species_value_id ?? '' }}"
                @selected(old('breed_type', $animal->breed_type) === $option->name)
            >
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>
    <script type="application/json" id="breed-catalog">@json($breedCatalog ?? [])</script>
    <script type="application/json" id="species-id-map">@json(
        collect($speciesOptions ?? [])->mapWithKeys(function ($option) {
            $value = \App\Support\SpeciesGuidance::findByCommonName($option['name'] ?? '');
            return [$option['name'] => $value?->id];
        })
    )</script>

    <label for="sex">Sex</label>
    <select id="sex" name="sex" required>
        @foreach (AnimalSex::cases() as $sex)
            <option value="{{ $sex->value }}" @selected(old('sex', $animal->sex?->value ?? 'unknown') === $sex->value)>{{ $sex->label() }}</option>
        @endforeach
    </select>

    <label for="date_of_birth">Date of birth</label>
    <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', optional($animal->date_of_birth)->format('Y-m-d')) }}">

    <label for="age_years">Age (years)</label>
    <input id="age_years" name="age_years" type="number" min="0" max="200" value="{{ old('age_years', $animal->age_years) }}">

    <label for="body_covering">Body covering</label>
    <select id="body_covering" name="body_covering">
        <option value="">— Not set —</option>
        @foreach (($lookupOptions['body_covering'] ?? collect()) as $option)
            <option value="{{ $option->name }}" @selected(old('body_covering', $animal->body_covering) === $option->name)>
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>

    <label for="colour">Colour</label>
    <select id="colour" name="colour">
        <option value="">— Not set —</option>
        @foreach (($lookupOptions['colour'] ?? collect()) as $option)
            <option value="{{ $option->name }}" @selected(old('colour', $animal->colour) === $option->name)>
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>

    <label for="identifying_code">Identifying code</label>
    <input id="identifying_code" name="identifying_code" type="text" value="{{ old('identifying_code', $animal->identifying_code) }}">

    <label for="microchip_or_ring">Microchip or ring</label>
    <input id="microchip_or_ring" name="microchip_or_ring" type="text" value="{{ old('microchip_or_ring', $animal->microchip_or_ring) }}" maxlength="255">
</fieldset>

<fieldset id="wildlife_trade_fields" data-wildlife-trade @if (! $showWildlife) hidden @endif>
    <legend>Wildlife trade details</legend>
    <p id="split_annex_rule" class="hint" @if (! WildlifeTrade::speciesHasWildlifeListingByName(old('species', $animal->species)) || ! (SpeciesGuidance::attributesForName(old('species', $animal->species))?->isSplitListedAnnex())) hidden @endif>
        GB annex rule: <strong id="split_annex_rule_text">{{ SpeciesGuidance::attributesForName(old('species', $animal->species))?->annexBadge() }}</strong>
        — choose the annex that applies to this animal.
    </p>

    <label for="subspecies_or_population">Subspecies or population of origin</label>
    <input id="subspecies_or_population" name="subspecies_or_population" type="text" value="{{ old('subspecies_or_population', $animal->subspecies_or_population) }}" maxlength="255" placeholder="e.g. B. c. occidentalis">

    <label for="wildlife_source">Source</label>
    <select id="wildlife_source" name="wildlife_source">
        <option value="">— Not set —</option>
        @foreach (WildlifeSource::cases() as $source)
            <option value="{{ $source->value }}" @selected(old('wildlife_source', $animal->wildlife_source?->value) === $source->value)>{{ $source->label() }}</option>
        @endforeach
    </select>

    <label for="hybrid_generation">Hybrid generation</label>
    <input id="hybrid_generation" name="hybrid_generation" type="text" value="{{ old('hybrid_generation', $animal->hybrid_generation) }}" maxlength="32" placeholder="e.g. F1">

    <p id="dwa_generation_hint" class="hint" @if ($animal->suggestedDwaDisplay() === null) hidden @endif>
        DWA guidance from generation: <strong id="dwa_generation_hint_text">{{ $animal->suggestedDwaDisplay() ?? '' }}</strong>
    </p>
</fieldset>

<fieldset>
    <legend>Care and location</legend>
    <label for="location">Location / unit</label>
    <input id="location" name="location" type="text" value="{{ old('location', $animal->location) }}">

    <label for="enclosure_id">Enclosure</label>
    <select id="enclosure_id" name="enclosure_id">
        <option value="">— None —</option>
        @foreach ($enclosures ?? [] as $enclosure)
            <option value="{{ $enclosure->id }}" @selected((string) old('enclosure_id', $animal->enclosure_id) === (string) $enclosure->id)>
                {{ $enclosure->label() }} ({{ $enclosure->occupancyLabel() }}){{ $enclosure->isFull() ? ' — full' : '' }}
            </option>
        @endforeach
    </select>
    <p class="hint">Manage the list under <a href="{{ route('enclosures.index') }}">Enclosures</a>. You can place an animal in a full enclosure; EASM shows a warning.</p>

    <label for="cites_annex">GB wildlife trade annex</label>
    <select id="cites_annex" name="cites_annex" data-annex-select>
        <option value="">— Not recorded —</option>
        @foreach (CitesAnnex::cases() as $annex)
            <option value="{{ $annex->value }}" @selected(old('cites_annex', $animal->cites_annex?->value) === $annex->value)>{{ $annex->label() }}</option>
        @endforeach
    </select>
    <p class="hint">Annex under the UK wildlife trade regulations. Check the species' current listing; EASM does not look it up. Certificates are added on the animal's Legal tab.</p>

    <label class="check" for="cites_exempt_annex_x">
        <input id="cites_exempt_annex_x" name="cites_exempt_annex_x" type="checkbox" value="1" @checked(old('cites_exempt_annex_x', $animal->cites_exempt_annex_x))>
        Captive-bred and exempt under Annex X (no Article 10 needed)
    </label>
    <p class="hint">Only for Annex A animals of species on Annex X, such as the Testudo tortoises being added. Check the species and the evidence you need with APHA. This is not legal advice.</p>

    <label for="cites_exemption_note">Exemption note</label>
    <textarea id="cites_exemption_note" name="cites_exemption_note" maxlength="2000" rows="2" placeholder="Breeder, hatch date, evidence held">{{ old('cites_exemption_note', $animal->cites_exemption_note) }}</textarea>

    <label for="cites">CITES reference</label>
    <input id="cites" name="cites" type="text" value="{{ old('cites', $animal->cites) }}" placeholder="Appendix, permit or reference number">

    <label for="dwa">DWA</label>
    <input id="dwa" name="dwa" type="text" value="{{ old('dwa', $animal->dwa) }}">

    <label for="bonded_animals">Bonded animals</label>
    <input id="bonded_animals" name="bonded_animals" type="text" value="{{ old('bonded_animals', $animal->bonded_animals) }}" placeholder="Names or codes of bonded animals">

    <label for="entry_reason">Entry reason</label>
    <select id="entry_reason" name="entry_reason">
        <option value="">— Not set —</option>
        @foreach (($lookupOptions['entry_reason'] ?? collect()) as $option)
            <option value="{{ $option->name }}" @selected(old('entry_reason', $animal->entry_reason) === $option->name)>
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>

    <label for="flags">Flags</label>
    @php
        $selectedFlags = old('flags', $animal->flags ?? []);
        if (! is_array($selectedFlags)) {
            $selectedFlags = $selectedFlags ? [$selectedFlags] : [];
        }
    @endphp
    <select id="flags" name="flags[]" multiple size="5" aria-describedby="flags-hint">
        @foreach (($lookupOptions['flags'] ?? collect()) as $option)
            <option value="{{ $option->name }}" @selected(in_array($option->name, $selectedFlags, true))>
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>
    <p id="flags-hint" class="hint">Hold Ctrl (or Cmd) to select more than one. Clear the selection to remove all flags.</p>

    <label class="check" for="non_shelter">
        <input id="non_shelter" name="non_shelter" type="checkbox" value="1" @checked(old('non_shelter', $animal->non_shelter))>
        Non-shelter animal
    </label>

    <label class="check" for="is_adoptable">
        <input id="is_adoptable" name="is_adoptable" type="checkbox" value="1" @checked(old('is_adoptable', $animal->is_adoptable))>
        Listed for public adoption
    </label>
</fieldset>

<fieldset>
    <legend>Death (if applicable)</legend>
    <label for="deceased_at">Date of death</label>
    <input id="deceased_at" name="deceased_at" type="date" value="{{ old('deceased_at', optional($animal->deceased_at)->format('Y-m-d')) }}">

    <label for="death_reason">Death reason</label>
    <select id="death_reason" name="death_reason">
        <option value="">— Not set —</option>
        @foreach (($lookupOptions['death_reason'] ?? collect()) as $option)
            <option value="{{ $option->name }}" @selected(old('death_reason', $animal->death_reason) === $option->name)>
                {{ $option->name }}@if (! $option->active) (retired)@endif
            </option>
        @endforeach
    </select>
</fieldset>

<fieldset>
    <legend>Primary photo</legend>
    @if ($animal->primaryPhotoUrl())
        <p><img class="photo" src="{{ $animal->primaryPhotoUrl() }}" alt="Primary photo of {{ $animal->name }}"></p>
    @endif
    <label for="primary_photo">{{ $animal->exists ? 'Replace primary photo' : 'Primary photo' }}</label>
    <input id="primary_photo" name="primary_photo" type="file" accept="image/*">
</fieldset>

@include('partials.custom-fields-fieldset', [
    'customFieldDefinitions' => $customFieldDefinitions ?? collect(),
    'owner' => $animal,
])
