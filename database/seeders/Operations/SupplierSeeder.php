<?php

namespace Database\Seeders\Operations;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Seed active raw-material suppliers using SupplierFactory.
     */
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'PT Agro Rumput Laut Nusantara',
                'contact_person' => 'Budi Santoso',
                'phone' => '0215550101',
                'email' => 'supply@agrorumputlaut.id',
                'address' => 'Kawasan Industri Cikarang, Bekasi, Jawa Barat',
            ],
            [
                'name' => 'CV Roastery Robusta Lampung',
                'contact_person' => 'Siti Rahmawati',
                'phone' => '07215550202',
                'email' => 'orders@robustalampung.id',
                'address' => 'Jl. Raden Intan No. 88, Bandar Lampung',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['name' => $supplier['name']],
                Supplier::factory()->raw($supplier)
            );
        }
    }
}
