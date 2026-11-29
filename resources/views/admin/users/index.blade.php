@extends('layouts.app')

@section('title', 'Users · '.config('app.name'))

@section('content')
    <div class="page-header">
        <div>
            <h1>Users</h1>
            <p class="hint">Staff accounts for this shelter. Disable an account to block every sign-in method.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('admin.users.create') }}">Add user</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Sign-in</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role?->label() }}</td>
                    <td>
                        @if ($user->isCloudronOnly())
                            Cloudron only
                        @elseif ($user->oidc_sub)
                            Local and Cloudron
                        @else
                            Local password
                        @endif
                    </td>
                    <td>{{ $user->disabled ? 'Disabled' : 'Active' }}</td>
                    <td><a href="{{ route('admin.users.edit', $user) }}">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $users->links() }}
@endsection
