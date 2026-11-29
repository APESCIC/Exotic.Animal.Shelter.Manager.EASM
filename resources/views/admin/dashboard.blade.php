@extends('layouts.app')

@section('title', 'Administration · '.config('app.name'))

@section('content')
    <h1>Administration</h1>
    <p class="hint">Admin-only area for this shelter install.</p>

    <div class="card-grid">
        <section class="card">
            <h2>Organisation</h2>
            <p class="hint">Shelter name, UK locale, and timezone.</p>
            <a class="button" href="{{ route('admin.settings.edit') }}">Organisation settings</a>
            <a class="button" href="{{ route('admin.about') }}">About</a>
        </section>
        <section class="card">
            <h2>Lookups and fields</h2>
            <p class="hint">Reusable lists and extra fields for animal and people records.</p>
            <a class="button" href="{{ route('admin.lookups.index') }}">Lookups</a>
            <a class="button" href="{{ route('admin.custom-fields.index') }}">Custom fields</a>
            <a class="button" href="{{ route('admin.document-templates.index') }}">Document templates</a>
            <a class="button" href="{{ route('admin.publishing.edit') }}">Partner feed</a>
            <a class="button" href="{{ route('admin.backups.index') }}">Backups</a>
            <a class="button" href="{{ route('admin.update.index') }}">Update</a>
        </section>
    </div>
@endsection
