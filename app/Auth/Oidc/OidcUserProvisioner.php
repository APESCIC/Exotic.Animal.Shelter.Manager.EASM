<?php

namespace App\Auth\Oidc;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Arr;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

class OidcUserProvisioner
{
    /**
     * Match by sub then email; provision only when allowed; map groups to roles.
     *
     * @param  array<string, mixed>  $rawClaims
     */
    public function resolve(SocialiteUser $socialiteUser, array $rawClaims = [], bool $allowProvision = true): User
    {
        $sub = (string) ($socialiteUser->getId() ?: '');
        $email = strtolower((string) ($socialiteUser->getEmail() ?: ''));
        $name = (string) ($socialiteUser->getName() ?: $email ?: $sub);

        if ($sub === '' && $email === '') {
            throw new RuntimeException('The OpenID provider did not return a subject or email.');
        }

        $user = null;
        if ($sub !== '') {
            $user = User::query()->where('oidc_sub', $sub)->first();
        }
        if ($user === null && $email !== '') {
            $user = User::query()->where('email', $email)->first();
        }

        $role = $this->roleFromGroups($rawClaims);

        if ($user === null) {
            if (! $allowProvision) {
                throw new RuntimeException('No matching EASM user. Ask an admin to invite you, or sign in with a local account.');
            }

            if ($email === '') {
                throw new RuntimeException('Cannot create an EASM user without an email from the OpenID provider.');
            }

            $user = User::query()->create([
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
                'password' => null,
                'role' => $role,
                'oidc_sub' => $sub !== '' ? $sub : null,
                'disabled' => false,
            ]);
        } else {
            $updates = [];
            if ($sub !== '' && $user->oidc_sub !== $sub) {
                $updates['oidc_sub'] = $sub;
            }
            if ($role !== UserRole::Readonly || $user->role === UserRole::Readonly) {
                // Only raise role from group map when a map applies; never demote admins silently.
                if ($role !== UserRole::Readonly) {
                    $updates['role'] = $role;
                }
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        }

        if ($user->isDisabled()) {
            throw new RuntimeException('This account is disabled.');
        }

        return $user->fresh();
    }

    /**
     * First admin during install: must match email, sub, or group from install settings.
     *
     * @param  array<string, mixed>  $rawClaims
     */
    public function resolveFirstAdmin(SocialiteUser $socialiteUser, array $rawClaims, array $installCriteria): User
    {
        $sub = (string) ($socialiteUser->getId() ?: '');
        $email = strtolower((string) ($socialiteUser->getEmail() ?: ''));
        $groups = $this->groups($rawClaims);

        $wantedEmail = strtolower((string) ($installCriteria['email'] ?? ''));
        $wantedSub = (string) ($installCriteria['sub'] ?? '');
        $wantedGroup = (string) ($installCriteria['group'] ?? '');

        $matches = false;
        if ($wantedEmail !== '' && $email !== '' && hash_equals($wantedEmail, $email)) {
            $matches = true;
        }
        if ($wantedSub !== '' && $sub !== '' && hash_equals($wantedSub, $sub)) {
            $matches = true;
        }
        if ($wantedGroup !== '' && in_array($wantedGroup, $groups, true)) {
            $matches = true;
        }

        // When groups claim is missing, email (or sub) entered at install is enough.
        if ($wantedGroup !== '' && $groups === [] && ($wantedEmail !== '' || $wantedSub !== '')) {
            $matches = ($wantedEmail !== '' && $email !== '' && hash_equals($wantedEmail, $email))
                || ($wantedSub !== '' && $sub !== '' && hash_equals($wantedSub, $sub));
        }

        if (! $matches) {
            throw new RuntimeException('This Cloudron account is not the first admin chosen at install.');
        }

        if ($email === '') {
            throw new RuntimeException('The OpenID provider did not return an email for the first admin.');
        }

        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) ($socialiteUser->getName() ?: $email),
                'password' => null,
                'role' => UserRole::Admin,
                'oidc_sub' => $sub !== '' ? $sub : null,
                'disabled' => false,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $rawClaims
     */
    public function roleFromGroups(array $rawClaims): UserRole
    {
        $mapJson = (string) config('easm.oidc.group_role_map', '');
        $map = [];
        if ($mapJson !== '') {
            $decoded = json_decode($mapJson, true);
            if (is_array($decoded)) {
                $map = $decoded;
            }
        }

        foreach ($this->groups($rawClaims) as $group) {
            if (isset($map[$group]) && is_string($map[$group])) {
                $role = UserRole::tryFrom($map[$group]);
                if ($role !== null) {
                    return $role;
                }
            }
        }

        return UserRole::Readonly;
    }

    /**
     * @param  array<string, mixed>  $rawClaims
     * @return list<string>
     */
    public function groups(array $rawClaims): array
    {
        $groups = Arr::get($rawClaims, 'groups', []);
        if (! is_array($groups)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $groups)));
    }
}
