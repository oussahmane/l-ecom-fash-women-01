<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->assertFalse(app('router')->has('filament.admin.auth.register'));
    }

    public function test_owner_can_open_the_dashboard_and_user_management(): void
    {
        $owner = User::factory()->withRole('owner')->create();

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.dashboard.body'), false);

        $this->actingAs($owner)->get('/admin/users')->assertOk();
        $this->assertTrue($owner->can('settings.manage'));
        $this->assertTrue($owner->can('users.manage'));
        $this->assertTrue($owner->can('orders.correct'));
    }

    public function test_manager_can_operate_the_shop_but_not_owner_settings(): void
    {
        $manager = User::factory()->withRole('manager')->create();

        $this->actingAs($manager)->get('/admin')->assertOk();
        $this->actingAs($manager)->get('/admin/users')->assertForbidden();
        $this->assertTrue($manager->can('products.manage'));
        $this->assertTrue($manager->can('orders.update'));
        $this->assertFalse($manager->can('settings.manage'));
        $this->assertFalse($manager->can('marketing.manage'));
        $this->assertFalse($manager->can('users.manage'));
        $this->assertFalse($manager->can('orders.correct'));
    }

    public function test_staff_can_open_operations_and_not_catalog_settings(): void
    {
        $staff = User::factory()->withRole('staff')->create();

        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->assertTrue($staff->can('orders.view'));
        $this->assertTrue($staff->can('messages.manage'));
        $this->assertFalse($staff->can('products.manage'));
        $this->assertFalse($staff->can('settings.manage'));
    }

    public function test_users_without_a_role_or_an_active_account_cannot_enter(): void
    {
        $plain = User::factory()->create();
        $inactive = User::factory()->inactive()->withRole('staff')->create();

        $this->actingAs($plain)->get('/admin')->assertForbidden();
        $this->actingAs($inactive)->get('/admin')->assertForbidden();

        auth()->logout();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $plain->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $inactive->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_owner_can_sign_in_through_the_login_form(): void
    {
        $owner = User::factory()->withRole('owner')->create();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $owner->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($owner);
    }

    public function test_the_last_owner_cannot_remove_their_own_account(): void
    {
        $owner = User::factory()->withRole('owner')->create();

        $this->assertFalse($owner->can('delete', $owner));
        $this->assertTrue(app(\App\Policies\UserPolicy::class)->isLastOwner($owner));
    }

    public function test_an_arabic_administrator_sees_an_rtl_panel(): void
    {
        $owner = User::factory()->withRole('owner')->create(['locale' => 'ar']);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('dir="rtl"', false);
    }
}
