<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_creates_one_owner_without_a_stored_password(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Maison Owner',
            '--email' => 'owner@example.com',
            '--password' => 'Stable-Owner-Pass',
        ])->assertSuccessful();

        $owner = User::query()->where('email', 'owner@example.com')->first();

        $this->assertNotNull($owner);
        $this->assertTrue($owner->hasRole('owner'));
        $this->assertTrue($owner->can('users.manage'));
        $this->assertTrue($owner->canAccessPanel(filament()->getPanel('admin')));

        $this->artisan('app:create-admin', [
            '--name' => 'Second',
            '--email' => 'second@example.com',
            '--password' => 'Stable-Owner-Pass',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_a_short_password_is_rejected(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Maison Owner',
            '--email' => 'owner@example.com',
            '--password' => 'short-pass',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
