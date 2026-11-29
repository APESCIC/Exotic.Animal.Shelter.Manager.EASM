@php
    use App\Enums\CitesAnnex;
    use App\Enums\CitesCertificateType;
    use App\Services\CitesRegister;
    use App\Support\UkDate;
    $role = auth()->user()?->role;
@endphp

<p class="hint">CITES and Dangerous Wild Animals records for this animal.</p>

<table>
    <tr>
        <th>CITES Annex</th>
        <td>
            {{ $animal->cites_annex?->label() ?? 'Not recorded' }}
            @if ($animal->isPresumedAnnexA())
                <x-badge tone="cites" data-presumed-annex-a>Presumed Annex A</x-badge>
            @endif
            @if ($animal->isMissingArticleTen())
                <x-badge tone="dwa" data-missing-article-10>{{ CitesRegister::NO_ARTICLE_TEN }}</x-badge>
            @elseif ($animal->isAnnexXExempt())
                <x-badge tone="cites" data-annex-x-exempt>Exempt (Annex X)</x-badge>
            @elseif ($animal->cites_annex === CitesAnnex::A && ! $animal->citesCertificates->contains('type', CitesCertificateType::Article10) && ($coverUntil = $animal->articleTenCoverUntil()))
                <x-badge tone="cites" data-export-permit-cover>Covered by export permit until {{ UkDate::format($coverUntil) }}</x-badge>
            @endif
        </td>
    </tr>
    @if ($animal->isAnnexXExempt() && $animal->cites_exemption_note)
        <tr>
            <th>Exemption note</th>
            <td class="prewrap">{{ $animal->cites_exemption_note }}</td>
        </tr>
    @endif
    <tr>
        <th>CITES reference</th>
        <td>
            {{ $animal->cites ?: '—' }}
            @if ($animal->hasCitesListing())
                <x-badge tone="cites">Listed</x-badge>
            @endif
        </td>
    </tr>
    <tr>
        <th>DWA</th>
        <td>
            {{ $animal->dwa ?: '—' }}
            @if ($suggestedDwa = $animal->suggestedDwaDisplay())
                <span class="hint">Generation guidance: {{ $suggestedDwa }}</span>
            @endif
            @if ($animal->hasDwaListing())
                <x-badge tone="dwa">Licensed</x-badge>
            @endif
        </td>
    </tr>
    @if ($animal->subspecies_or_population)
        <tr><th>Subspecies / population</th><td>{{ $animal->subspecies_or_population }}</td></tr>
    @endif
    @if ($animal->wildlife_source)
        <tr><th>Source</th><td>{{ $animal->wildlife_source->label() }}</td></tr>
    @endif
    @if ($animal->hybrid_generation)
        <tr><th>Hybrid generation</th><td>{{ $animal->hybrid_generation }}</td></tr>
    @endif
    @if ($animal->microchip_or_ring)
        <tr><th>Microchip or ring</th><td>{{ $animal->microchip_or_ring }}</td></tr>
    @endif
</table>

@if ($role?->canManageAnimals())
    <p><a class="button" href="{{ route('animals.edit', $animal) }}#cites_annex">Edit CITES / DWA</a></p>
@endif

<h3>DWA licences</h3>
@if ($animal->dwaLicences->isEmpty())
    <p class="hint">Not linked to a DWA licence. Link animals from the licence under <a href="{{ route('compliance.dwa.index') }}">DWA licences</a>.</p>
@else
    <table>
        <thead>
            <tr><th>Licence</th><th>Council</th><th>Expires</th></tr>
        </thead>
        <tbody>
            @foreach ($animal->dwaLicences as $licence)
                <tr data-dwa-licence="{{ $licence->id }}">
                    <td><a href="{{ route('compliance.dwa.show', $licence) }}">{{ $licence->licence_number }}</a></td>
                    <td>{{ $licence->issuing_authority }}</td>
                    <td>
                        {{ UkDate::format($licence->expires_on) }}
                        <x-badge :tone="$licence->statusTone()">{{ $licence->statusLabel() }}</x-badge>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h3>CITES certificates</h3>
@include('compliance._not-legal-advice')

@if ($animal->citesCertificates->isEmpty())
    <p class="hint">No certificates on file.</p>
@else
    <table>
        <thead>
            <tr><th>Certificate</th><th>Scope</th><th>Number</th><th>Issued</th><th>File</th><th>Notes</th><th><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
            @foreach ($animal->citesCertificates as $certificate)
                <tr data-certificate="{{ $certificate->id }}">
                    <td>{{ $certificate->type->label() }}</td>
                    <td>{{ $certificate->article10_scope?->label() ?? '—' }}</td>
                    <td>{{ $certificate->certificate_number }}</td>
                    <td>{{ $certificate->issued_on ? UkDate::format($certificate->issued_on) : '—' }}</td>
                    <td>
                        @if ($certificate->hasFile() && $role?->canViewCompliance())
                            <a href="{{ route('cites-certificates.download', $certificate) }}">{{ $certificate->original_name ?? 'Download' }}</a>
                        @elseif ($certificate->hasFile())
                            On file
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $certificate->notes ?: '—' }}</td>
                    <td>
                        @if ($role?->canManageAnimals())
                            <form class="inline-form" method="post" action="{{ route('cites-certificates.destroy', $certificate) }}" onsubmit="return window.confirm('Remove this certificate and its file?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="linkish">Remove</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($role?->canManageAnimals())
    <details class="card">
        <summary>Add certificate</summary>
        <form method="post" action="{{ route('animals.cites-certificates.store', $animal) }}" enctype="multipart/form-data">
            @csrf
            <label for="certificate_type">Type</label>
            <select id="certificate_type" name="type" required>
                @foreach (CitesCertificateType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type', CitesCertificateType::Article10->value) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>

            <label for="article10_scope">Article 10 scope</label>
            <select id="article10_scope" name="article10_scope">
                <option value="">— Not set —</option>
                @foreach (\App\Enums\Article10Scope::cases() as $scope)
                    <option value="{{ $scope->value }}" @selected(old('article10_scope') === $scope->value)>{{ $scope->label() }}</option>
                @endforeach
            </select>

            <label for="certificate_number">Certificate number</label>
            <input id="certificate_number" type="text" name="certificate_number" value="{{ old('certificate_number') }}" required maxlength="255">

            <label for="issued_on">Issued on</label>
            <input id="issued_on" type="date" name="issued_on" value="{{ old('issued_on') }}">

            <label for="certificate_file">Scan or PDF (optional)</label>
            <input id="certificate_file" type="file" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png">
            <p class="hint">Stored privately. Only admin, staff and read-only users can download it.</p>

            <label for="certificate_notes">Notes</label>
            <input id="certificate_notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="2000">

            <p><button type="submit" class="button-primary">Add certificate</button></p>
        </form>
    </details>
@endif
