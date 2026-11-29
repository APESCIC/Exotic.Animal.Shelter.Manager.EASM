<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_and_change_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Staff',
                'email' => 'newstaff@easm.test',
                'role' => UserRole::Staff->value,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'newstaff@easm.test')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Staff, $user->role);
        $this->assertFalse($user->disabled);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'New Staff',
                'email' => 'newstaff@easm.test',
                'role' => UserRole::Volunteer->value,
                'disabled' => false,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(UserRole::Volunteer, $user->fresh()->role);
    }

    public function test_disabled_local_user_cannot_sign_in(): void
    {
        $user = User::factory()->staff()->disabled()->create([
            'email' => 'disabled@easm.test',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_reset_link_works_once_and_expires(): void
    {
        Notification::fake();

        $user = User::factory()->staff()->create([
            'email' => 'resetme@easm.test',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $token = $notification->token;

            $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
                ->assertOk();

            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'new-password-99',
                'password_confirmation' => 'new-password-99',
            ])->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('new-password-99', $user->fresh()->password));

            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'another-password-99',
                'password_confirmation' => 'another-password-99',
            ])->assertSessionHasErrors('email');

            $this->assertTrue(Hash::check('new-password-99', $user->fresh()->password));

            return true;
        });
    }

    public function test_cloudron_only_user_stores_sub_and_is_not_offered_password_reset(): void
    {
        $user = User::factory()->cloudronOnly('cloudron-sub-1')->create([
            'email' => 'oidc@easm.test',
        ]);

        $this->assertNull($user->password);
        $this->assertSame('cloudron-sub-1', $user->oidc_sub);
        $this->assertTrue($user->isCloudronOnly());

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasErrors('email');

        Notification::fake();
        Notification::assertNothingSent();
    }

    public function test_staff_cannot_manage_users(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->staff()->create([
            'email' => 'expire@easm.test',
        ]);

        $token = Password::createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subHours(2)]);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-99',
            'password_confirmation' => 'new-password-99',
        ])->assertSessionHasErrors('email');
    }
}
