<?php

namespace Database\Seeders\Users;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed verified demo accounts (Admin, Manager, Customer) and default address using factories.
     */
    public function run(): void
    {
        if (Role::count() === 0) {
            $this->call(RoleAndPermissionSeeder::class);
        }

        $accounts = [
            [
                'role' => 'admin',
                'name' => 'Admin Seduh',
                'email' => 'admin@seduh.test',
                'phone' => '081200000001',
            ],
            [
                'role' => 'manager',
                'name' => 'Manager Seduh',
                'email' => 'manager@seduh.test',
                'phone' => '081200000002',
            ],
            [
                'role' => 'customer',
                'name' => 'Customer Seduh',
                'email' => 'customer@seduh.test',
                'phone' => '081200000003',
            ],
        ];

        $customer = null;

        foreach ($accounts as $account) {
            $attributes = User::factory()->raw([
                'name' => $account['name'],
                'email' => $account['email'],
                'phone' => $account['phone'],
            ]);

            $user = User::updateOrCreate(
                ['email' => $account['email']],
                $attributes
            );

            $user->syncRoles([$account['role']]);

            if ($account['role'] === 'customer') {
                $customer = $user;
            }
        }

        $jakartaBarat = City::where('name', 'Jakarta Barat')
            ->where('type', 'kota')
            ->first();

        if ($customer && $jakartaBarat) {
            $addressAttributes = Address::factory()
                ->defaultAddress()
                ->raw([
                    'user_id' => $customer->id,
                    'city_id' => $jakartaBarat->id,
                    'label' => 'Kos BINUS Anggrek',
                    'recipient_name' => $customer->name,
                    'recipient_phone' => '081200000003',
                    'street_line' => 'Jl. Kebon Jeruk Raya No. 27',
                    'district' => 'Kebon Jeruk',
                    'postal_code' => '11530',
                ]);

            Address::updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'label' => 'Kos BINUS Anggrek',
                ],
                $addressAttributes
            );
        }
    }
}
