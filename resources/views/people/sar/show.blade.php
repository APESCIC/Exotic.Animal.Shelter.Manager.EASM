@extends('layouts.app')

@section('title', 'SAR #'.$sar->id.' · '.$person->name)

@section('content')
    <div class="page-header">
        <div>
            <h1>Subject access request #{{ $sar->id }}</h1>
            <p class="hint">Due {{ $sar->due_on?->format('d/m/Y') }}. Received {{ $sar->received_on?->format('d/m/Y') }}.</p>
        </div>
        <div class="page-actions">
            <a class="button" href="{{ route('people.sar.index', $person) }}">All SARs</a>
            <form method="post" action="{{ route('people.sar.export', [$person, $sar]) }}">
                @csrf
                <button type="submit" class="button button-primary">Download export ZIP</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <p class="flash" role="status">{{ session('status') }}</p>
    @endif

    <h2>SAR log</h2>
    <form method="post" action="{{ route('people.sar.update', [$person, $sar]) }}" class="stack">
        @csrf
        @method('PUT')
        <label>ID requested on <input type="date" name="id_requested_on" value="{{ old('id_requested_on', optional($sar->id_requested_on)->toDateString()) }}"></label>
        <label>ID received on <input type="date" name="id_received_on" value="{{ old('id_received_on', optional($sar->id_received_on)->toDateString()) }}"></label>
        <label>Fee paid on <input type="date" name="fee_paid_on" value="{{ old('fee_paid_on', optional($sar->fee_paid_on)->toDateString()) }}"></label>
        <label>Clarification asked on <input type="date" name="clarification_asked_on" value="{{ old('clarification_asked_on', optional($sar->clarification_asked_on)->toDateString()) }}"></label>
        <label>Clarification answered on <input type="date" name="clarification_answered_on" value="{{ old('clarification_answered_on', optional($sar->clarification_answered_on)->toDateString()) }}"></label>
        <label>
            Extension months
            <select name="extension_months" @disabled(! $canExtend && ! $sar->extension_notice_on)>
                <option value="">None</option>
                <option value="1" @selected((int) $sar->extension_months === 1)>1</option>
                <option value="2" @selected((int) $sar->extension_months === 2)>2</option>
            </select>
            @unless ($canExtend || $sar->extension_notice_on)
                <span class="hint">Extension disabled after the first month.</span>
            @endunless
        </label>
        <label>Extension notice sent on <input type="date" name="extension_notice_on" value="{{ old('extension_notice_on', optional($sar->extension_notice_on)->toDateString()) }}" @disabled(! $canExtend && ! $sar->extension_notice_on)></label>
        <button type="submit" class="button">Save log</button>
    </form>

    <h2>Withhold / redact</h2>
    <form method="post" action="{{ route('people.sar.withhold', [$person, $sar]) }}" class="stack">
        @csrf
        <label>
            Record type
            <select name="item_key" required>
                @foreach ($inventory as $key => $section)
                    <option value="{{ $key }}">{{ $section['label'] }} ({{ $key }})</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="item_label" id="sar-item-label" value="Person details">
        <label>
            Reason
            <select name="reason" required>
                @foreach ($withholdReasons as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Notes <textarea name="notes" rows="2"></textarea></label>
        <button type="submit" class="button">Record withhold</button>
    </form>

    @if ($sar->withholds->isNotEmpty())
        <table>
            <thead>
                <tr><th>Item</th><th>Reason</th><th>Notes</th></tr>
            </thead>
            <tbody>
                @foreach ($sar->withholds as $w)
                    <tr>
                        <td>{{ $w->item_label }} ({{ $w->item_key }})</td>
                        <td>{{ $withholdReasons[$w->reason] ?? $w->reason }}</td>
                        <td>{{ $w->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Inventory</h2>
    <ul>
        @foreach ($inventory as $key => $section)
            <li>{{ $section['label'] }}: {{ count($section['rows']) }} record(s)@if ($sar->withholds->contains('item_key', $key)) — withheld @endif</li>
        @endforeach
    </ul>
@endsection
