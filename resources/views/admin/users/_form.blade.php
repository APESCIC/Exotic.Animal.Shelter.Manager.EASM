@php
    /** @var \App\Models\User|null $user */
@endphp

<label for="name">Name</label>
<input id="name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="255">
@error('name')<p class="error">{{ $message }}</p>@enderror

<label for="email">Email</label>
<input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required maxlength="255">
@error('email')<p class="error">{{ $message }}</p>@enderror

<label for="role">Role</label>
<select id="role" name="role" required>
    @foreach ($roles as $role)
        <option value="{{ $role->value }}" @selected(old('role', $user?->role?->value) === $role->value)>{{ $role->label() }}</option>
    @endforeach
</select>
@error('role')<p class="error">{{ $message }}</p>@enderror

@if ($user)
    <label>
        <input type="checkbox" name="disabled" value="1" @checked(old('disabled', $user->disabled))>
        Disabled (blocks every sign-in method)
    </label>
    @error('disabled')<p class="error">{{ $message }}</p>@enderror
@endif

@if (! $user || ! $user->isCloudronOnly())
    <label for="password">{{ $user ? 'New password (optional)' : 'Password' }}</label>
    <input id="password" name="password" type="password" autocomplete="new-password" @if (! $user) required @endif>
    @error('password')<p class="error">{{ $message }}</p>@enderror

    <label for="password_confirmation">Confirm password</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @if (! $user) required @endif>
@endif
