@extends('layouts.app')

@section('title', 'Add lookup list · '.config('app.name'))

@section('content')
    <h1>Add lookup list</h1>

    <form method="post" action="{{ route('admin.lookups.lists.store') }}" data-dirty-guard>
        @csrf
        @include('admin.lookups.lists._form')
        <p>
            <button type="submit" class="button-primary">Create list</button>
            <a class="button" href="{{ route('admin.lookups.index') }}">Cancel</a>
        </p>
    </form>
@endsection