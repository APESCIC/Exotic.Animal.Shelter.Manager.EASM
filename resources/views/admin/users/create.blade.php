@extends('layouts.app')

@section('title', 'Add user · '.config('app.name'))

@section('content')
    <h1>Add user</h1>
    <p class="hint">Creates a local password account. Cloudron-only accounts are provisioned when someone signs in with Cloudron.</p>

    <form method="post" action="{{ route('admin.users.store') }}" data-dirty-guard>
        @csrf
        @include('admin.users._form', ['user' => null])
        <button type="submit">Create user</button>
    </form>
@endsection
