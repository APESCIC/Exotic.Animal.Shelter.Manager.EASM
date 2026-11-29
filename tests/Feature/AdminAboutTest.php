<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AppVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_version_staff_cannot(): void
    {
        $version = AppVersion::current();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.about'))
            ->assertOk()
            ->assertSee($version, false);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.about'))
            ->assertForbidden();
    }
}
