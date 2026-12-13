<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\Gender;
use App\Enums\OrderStatus;
use App\Livewire\Admin\UserRoleManager;
use App\Livewire\Customer\AddressBook;
use App\Livewire\Customer\UserInfoForm;
use App\Livewire\Operations\OrderQueueManager;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\User;
use App\Models\UserInfo;
use App\Services\MidtransService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserInfoProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_info_is_lazy_created_and_synced_with_users_phone_on_profile(): void
    {
        $user = User::factory()->create([
            'phone' => null,
        ]);

        // Best practice: zero all-NULL row created at signup
        $this->assertDatabaseCount('user_infos', 0);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Personal Details &amp; Contact', false);

        $this->actingAs($user)
            ->withSession(['locale' => 'id'])
            ->get('/profile')
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Informasi Profil')
            ->assertSee('Data Diri &amp; Kontak', false)
            ->assertSee('Ubah Kata Sandi')
            ->assertSee('Hapus Akun');

        $this->actingAs($user)
            ->withSession(['locale' => 'id'])
            ->get('/addresses')
            ->assertOk()
            ->assertSee('Lokasi Pengiriman')
            ->assertSee('Alamat Tersimpan');

        \Illuminate\Support\Facades\Auth::logout();

        $this->withSession(['locale' => 'id'])
            ->get('/login')
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('Masuk dengan Google');

        $this->withSession(['locale' => 'id'])
            ->get('/register')
            ->assertOk()
            ->assertSee('Buat akun')
            ->assertSee('Daftar dengan Google');

        Livewire::actingAs($user)
            ->test(UserInfoForm::class)
            ->set('phone_number', '0812-3456-7890')
            ->set('gender', Gender::Male->value)
            ->set('birth_date', '2004-05-15')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->info);
        $this->assertSame('0812-3456-7890', $user->info->phone_number);
        $this->assertSame('0812-3456-7890', $user->phone);
        $this->assertSame(Gender::Male, $user->info->gender);
        $this->assertSame('2004-05-15', $user->info->birth_date?->format('Y-m-d'));
        $this->assertSame('https://wa.me/6281234567890', $user->whatsappUrl());

        // Clearing details removes the vertical 1:1 row cleanly and nulls users.phone
        Livewire::actingAs($user)
            ->test(UserInfoForm::class)
            ->call('clearInfo')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('user_infos', 0);
        $this->assertNull($user->fresh()->phone);
    }

    public function test_user_info_form_validates_phone_gender_and_birth_date(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(UserInfoForm::class)
            ->set('phone_number', '12345')
            ->set('gender', 'invalid_gender')
            ->set('birth_date', now()->addDay()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors(['phone_number', 'gender', 'birth_date']);

        $this->assertDatabaseCount('user_infos', 0);
    }

    public function test_saving_all_blank_fields_deletes_existing_user_info_row(): void
    {
        $user = User::factory()->create(['phone' => '081122334455']);
        UserInfo::create([
            'user_id' => $user->id,
            'phone_number' => '081122334455',
            'gender' => Gender::Female,
            'birth_date' => '2003-01-10',
        ]);

        Livewire::actingAs($user)
            ->test(UserInfoForm::class)
            ->set('phone_number', '')
            ->set('gender', '')
            ->set('birth_date', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('user_infos', 0);
        $this->assertNull($user->fresh()->phone);
    }

    public function test_user_info_integrates_with_address_book_midtrans_orders_and_admin_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@seduh.test')->firstOrFail();
        $manager = User::where('email', 'manager@seduh.test')->firstOrFail();
        $customer = User::where('email', 'customer@seduh.test')->firstOrFail();
        $pickup = PickupPoint::active()->firstOrFail();

        $customer->info->update([
            'phone_number' => '081987654321',
            'gender' => Gender::Female->value,
            'birth_date' => '2005-02-24',
        ]);
        $customer->update(['phone' => '081987654321']);

        // 1. AddressBook prefills phone
        Livewire::actingAs($customer->fresh())
            ->test(AddressBook::class)
            ->call('openCreateModal')
            ->assertSet('recipient_phone', '081987654321');

        // 2. Midtrans payload pulls user_infos phone
        $order = Order::create([
            'order_number' => 'SDH-20261213-UI01',
            'user_id' => $customer->id,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'pickup_point_id' => $pickup->id,
            'pickup_scheduled_at' => now()->addHours(2),
            'status' => OrderStatus::PendingPayment,
            'subtotal' => 27000,
            'discount_total' => 0,
            'grand_total' => 27000,
            'placed_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $payload = app(MidtransService::class)->buildSnapPayload($order->load(['user.info', 'items', 'shipment']), 'SDH-20261213-UI01-A1', 30);
        $this->assertSame('081987654321', $payload['customer_details']['phone']);

        // 3. Operations OrderQueueManager shows phone & WhatsApp click-to-chat
        Livewire::actingAs($manager)
            ->test(OrderQueueManager::class)
            ->call('selectOrder', $order->id)
            ->assertSee('081987654321')
            ->assertSee('https://wa.me/6281987654321', false);

        // 4. Admin UserRoleManager shows phone, WhatsApp link, gender & birth date
        Livewire::actingAs($admin)
            ->test(UserRoleManager::class)
            ->assertSee('081987654321')
            ->assertSee('https://wa.me/6281987654321', false)
            ->assertSee('24 Feb 2005');
    }

    public function test_demo_user_seeder_populates_user_infos_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, UserInfo::count());
        $this->assertSame('081200000003', User::where('email', 'customer@seduh.test')->firstOrFail()->contactPhone());
    }
}
