<?php

namespace App\Contracts;

use App\Models\Address;

interface ShippingRateProvider
{
    /**
     * @return array{name: string, street: string, city: string, province: string, postal_code: string, city_external_id: string}
     */
    public function origin(): array;

    /**
     * @return array{zone: int, code: string, is_jabodetabek: bool}
     */
    public function resolveZone(Address $address): array;

    public function billableKg(int $weightGrams): int;

    /**
     * @return array<int, array{
     *     code: string,
     *     label: string,
     *     available: bool,
     *     jabodetabek_only: bool,
     *     services: array<int, array{service: string, cost: int, eta: string, eta_en: string, eta_id: string}>
     * }>
     */
    public function availableCouriersForAddress(?Address $address, int $weightGrams): array;

    /**
     * @return array<int, array{service: string, cost: int, eta: string, eta_en: string, eta_id: string}>
     */
    public function availableServicesForCourier(?Address $address, string $courier, int $weightGrams): array;

    /**
     * @return array{
     *     courier: string,
     *     service: string,
     *     cost: int,
     *     zone: int,
     *     zone_code: string,
     *     is_jabodetabek: bool,
     *     weight_grams: int,
     *     billable_kg: int,
     *     eta: string,
     *     eta_en: string,
     *     eta_id: string
     * }|null
     */
    public function quote(?Address $address, string $courier, string $service, int $weightGrams): ?array;
}
