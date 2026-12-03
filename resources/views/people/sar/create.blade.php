@extends('layouts.app')

@section('title', 'Log SAR · '.$person->name)

@section('content')
    <div class="page-header">
        <div>
            <h1>Log subject access request</h1>
            <p class="hint">For {{ $person->name }}.</p>
        </div>
    </div>

    <form method="post" action="{{ route('people.sar.store', $person) }}" class="stack">
        @csrf
        <label>Date received <input type="date" name="received_on" value="{{ old('received_on', now()->toDateString()) }}" required></label>
        <label>ID requested on <input type="date" name="id_requested_on" value="{{ old('id_requested_on') }}"></label>
        <label>ID received on <input type="date" name="id_received_on" value="{{ old('id_received_on') }}"></label>
        <label>Fee paid on (rare) <input type="date" name="fee_paid_on" value="{{ old('fee_paid_on') }}"></label>
        <button type="submit" class="button button-primary">Create</button>
    </form>
@endsection
