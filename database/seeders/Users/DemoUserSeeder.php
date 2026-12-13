<?php

namespace Database\Seeders\Users;

use App\Enums\Gender;
use App\Models\Address;
use App\Models\City;
use App\Models\User;
use App\Models\UserInfo;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed verified demo accounts (Admin, Manager, Customer), optional user_infos, and default address.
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
                'gender' => Gender::Male->value,
                'birth_date' => '2003-04-12',
            ],
            [
                'role' => 'manager',
                'name' => 'Manager Seduh',
                'email' => 'manager@seduh.test',
                'phone' => '081200000002',
                'gender' => Gender::Female->value,
                'birth_date' => '2004-08-19',
            ],
            [
                'role' => 'customer',
                'name' => 'Customer Seduh',
                'email' => 'customer@seduh.test',
                'phone' => '081200000003',
                'gender' => Gender::Female->value,
                'birth_date' => '2005-02-24',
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

            UserInfo::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'phone_number' => $account['phone'],
                    'gender' => $account['gender'],
                    'birth_date' => $account['birth_date'],
                ]
            );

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
