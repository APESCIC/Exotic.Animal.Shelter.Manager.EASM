@extends('layouts.app')

@section('title', 'Edit user · '.config('app.name'))

@section('content')
    <h1>Edit user</h1>
    <p class="hint">Change role or disable the account. Leave the password blank to keep the current one.</p>

    @if ($user->isCloudronOnly())
        <p class="hint">This account signs in with Cloudron and has no local password. Password reset is not offered.</p>
    @endif

    <form method="post" action="{{ route('admin.users.update', $user) }}" data-dirty-guard>
        @csrf
        @method('PUT')
        @include('admin.users._form', ['user' => $user])
        <button type="submit">Save user</button>
    </form>
@endsection
