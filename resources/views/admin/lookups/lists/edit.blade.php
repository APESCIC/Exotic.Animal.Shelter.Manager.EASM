@extends('layouts.app')

@section('title', 'Edit lookup list · '.config('app.name'))

@section('content')
    <h1>Edit lookup list</h1>
    <p class="hint">{{ $list->name }} · <code>{{ $list->key }}</code></p>

    <form method="post" action="{{ route('admin.lookups.lists.update', $list) }}" data-dirty-guard>
        @csrf
        @method('PUT')
        @include('admin.lookups.lists._form')
        <p>
            <button type="submit" class="button-primary">Save list</button>
            <a class="button" href="{{ route('admin.lookups.show', $list) }}">Cancel</a>
        </p>
    </form>
@endsection