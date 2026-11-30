@extends('layouts.app')

@section('title', 'Quick links · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Quick links</h1>
            <p class="hint">Choose the daily screens that sit under the top bar. New accounts start with the default set.</p>
        </div>
    </div>

    <form method="post" action="{{ route('quick-links.update') }}" class="card">
        @csrf
        @method('PUT')

        <fieldset>
            <legend>Links to show</legend>
            <p class="hint">Tick the pages you want. Order follows this list.</p>
            <ul class="checklist">
                @foreach ($allowed as $option)
                    <li>
                        <label>
                            <input type="checkbox" name="routes[]" value="{{ $option['route'] }}"
                                @checked(in_array($option['route'], $selected, true))>
                            {{ $option['label'] }}
                        </label>
                    </li>
                @endforeach
            </ul>
        </fieldset>

        <p class="form-actions">
            <button type="submit">Save quick links</button>
            <a href="{{ route('home') }}">Cancel</a>
        </p>
    </form>
@endsection
