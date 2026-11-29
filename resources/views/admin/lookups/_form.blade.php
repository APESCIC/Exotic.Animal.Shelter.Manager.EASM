<label for="name">Name</label>
<input id="name" type="text" name="name" value="{{ old('name', $value->name) }}" required maxlength="255" autocomplete="off">

<label for="description">Description (optional)</label>
<input id="description" type="text" name="description" value="{{ old('description', $value->description) }}" maxlength="255">

<label for="sort_order">Display order</label>
<input id="sort_order" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $value->sort_order ?? 0) }}">

<label class="check" for="active">
    <input id="active" name="active" type="checkbox" value="1" @checked(old('active', $value->active ?? true))>
    Active (shown on new forms). Uncheck to retire — existing records keep this value.
</label>

@if (($list->key ?? null) === 'species')
    @php
        $attr = $speciesAttribute ?? null;
    @endphp
    <fieldset>
        <legend>Species guidance</legend>
        <p class="hint">Values are guidance with a checked-on date, not legal status. See docs/legal-checks.md.</p>

        <label for="scientific_name">Scientific name</label>
        <input id="scientific_name" type="text" name="scientific_name" value="{{ old('scientific_name', $attr?->scientific_name) }}" maxlength="255" autocomplete="off">

        <label for="taxonomic_group">Group</label>
        <input id="taxonomic_group" type="text" name="taxonomic_group" value="{{ old('taxonomic_group', $attr?->taxonomic_group) }}" maxlength="255" placeholder="e.g. Reptile - Snake">

        <label for="cites_appendix">CITES appendix</label>
        <input id="cites_appendix" type="text" name="cites_appendix" value="{{ old('cites_appendix', $attr?->cites_appendix) }}" maxlength="255" placeholder="e.g. II or II; I for populations of …">

        <label for="gb_wtr_annex">GB WTR annex</label>
        <input id="gb_wtr_annex" type="text" name="gb_wtr_annex" value="{{ old('gb_wtr_annex', $attr?->gb_wtr_annex) }}" maxlength="255" placeholder="e.g. B or B; A for …">

        <label for="dwa_listed">DWA</label>
        <input id="dwa_listed" type="text" name="dwa_listed" value="{{ old('dwa_listed', $attr?->dwa_listed) }}" maxlength="255" placeholder="yes, no, or a rule">

        <label for="checked_on">Checked on</label>
        <input id="checked_on" type="date" name="checked_on" value="{{ old('checked_on', optional($attr?->checked_on)->format('Y-m-d') ?? '2026-11-23') }}">

        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $attr?->notes) }}</textarea>
    </fieldset>
@endif
