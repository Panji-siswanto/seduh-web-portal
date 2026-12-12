<?php

namespace Tests\Feature;

use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Livewire\Admin\UserRoleManager;
use App\Livewire\ContactForm;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersAndContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_route_enforces_admin_only_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        $this->actingAs($admin)->get('/manage/admin/users')->assertOk()->assertSee('admin@seduh.test');
        $this->actingAs($manager)->get('/manage/admin/users')->assertForbidden();
        $this->actingAs($customer)->get('/manage/admin/users')->assertForbidden();
    }

    public function test_storefront_contact_form_persists_inquiries_to_contact_messages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        Livewire::actingAs($customer)
            ->test(ContactForm::class)
            ->assertSet('name', $customer->name)
            ->assertSet('email', $customer->email)
            ->set('name', 'Nadia Pratama')
            ->set('email', 'nadia@binus.ac.id')
            ->set('topic', 'Partnership & Bulk Orders')
            ->set('message', 'We would like to order 100 Seduh pouches for a BINUS seminar.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSet('email', $customer->email);

        $saved = ContactMessage::where('email', 'nadia@binus.ac.id')->firstOrFail();
        $this->assertSame($customer->id, $saved->user_id);
        $this->assertSame(ContactTopic::Partnership, $saved->topic);
        $this->assertSame(ContactStatus::New, $saved->status);
    }

    public function test_admin_can_toggle_other_user_active_status_and_change_spatie_role(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(UserRoleManager::class)
            ->call('updateRole', $customer->id, 'manager')
            ->call('toggleActive', $customer->id);

        $customer->refresh();
        $this->assertTrue($customer->hasRole('manager'));
        $this->assertFalse($customer->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_their_own_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(UserRoleManager::class)
            ->call('toggleActive', $admin->id)
            ->assertSee('cannot deactivate your own')
            ->call('updateRole', $admin->id, 'customer')
            ->assertSee('cannot remove your own admin role');

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasRole('admin'));
    }
}
