@extends('layouts.app')

@section('title', 'About · '.config('app.name'))

@section('content')
    <h1>About this install</h1>
    <p class="hint">Version and environment summary for administrators.</p>

    <table>
        <tr><th>Application version</th><td><code>{{ $version }}</code></td></tr>
        <tr><th>PHP</th><td>{{ $phpVersion }}</td></tr>
        <tr><th>Database</th><td>{{ $databaseDriver }}</td></tr>
        <tr><th>Last schema migration</th><td>{{ $schemaVersion ?: '—' }}</td></tr>
        <tr><th>Last web update</th><td>{{ $lastUpdate ?: '—' }}</td></tr>
    </table>

    <p><a href="{{ $changelogUrl }}" rel="noopener">CHANGELOG on GitHub</a></p>
    <p><a href="{{ route('admin.dashboard') }}">Back to administration</a></p>
@endsection