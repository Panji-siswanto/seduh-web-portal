<?php

namespace App\Services;

use App\Contracts\ShippingRateProvider;
use App\Models\Address;

class ShippingRateCalculator implements ShippingRateProvider
{
    public function origin(): array
    {
        return (array) config('shipping.origin');
    }

    public function billableKg(int $weightGrams): int
    {
        $minKg = max(1, (int) config('shipping.min_billable_kg', 1));
        $normalizedGrams = max(1, $weightGrams);

        return max($minKg, (int) ceil($normalizedGrams / 1000));
    }

    public function resolveZone(Address $address): array
    {
        $address->loadMissing('city.province');

        $zoneIndex = $this->determineZoneIndex($address);
        $zoneConfig = config("shipping.zones.{$zoneIndex}");

        return [
            'zone' => $zoneIndex,
            'code' => (string) ($zoneConfig['code'] ?? "zone_{$zoneIndex}"),
            'is_jabodetabek' => (bool) ($zoneConfig['jabodetabek'] ?? false),
        ];
    }

    public function availableCouriersForAddress(?Address $address, int $weightGrams): array
    {
        $couriers = (array) config('shipping.couriers', []);
        $zone = $address ? $this->resolveZone($address) : null;
        $zoneRates = $zone ? (array) config("shipping.zones.{$zone['zone']}.rates", []) : [];
        $kg = $this->billableKg($weightGrams);

        $results = [];

        foreach ($couriers as $code => $meta) {
            $rawServices = $zoneRates[$code] ?? [];
            $services = $this->formatServices($rawServices, $kg);

            $results[] = [
                'code' => $code,
                'label' => (string) ($meta['label'] ?? $code),
                'available' => $zone !== null ? ($services !== []) : true,
                'jabodetabek_only' => (bool) ($meta['jabodetabek_only'] ?? false),
                'services' => $services,
            ];
        }

        return $results;
    }

    public function availableServicesForCourier(?Address $address, string $courier, int $weightGrams): array
    {
        if (! $address) {
            return [];
        }

        $zone = $this->resolveZone($address);
        $rawServices = (array) config("shipping.zones.{$zone['zone']}.rates.{$courier}", []);

        return $this->formatServices($rawServices, $this->billableKg($weightGrams));
    }

    public function quote(?Address $address, string $courier, string $service, int $weightGrams): ?array
    {
        if (! $address) {
            return null;
        }

        $zone = $this->resolveZone($address);
        $entry = config("shipping.zones.{$zone['zone']}.rates.{$courier}.{$service}");

        if (! is_array($entry)) {
            return null;
        }

        $kg = $this->billableKg($weightGrams);
        $cost = $this->computeRate($entry, $kg);

        return [
            'courier' => $courier,
            'service' => $service,
            'cost' => $cost,
            'zone' => $zone['zone'],
            'zone_code' => $zone['code'],
            'is_jabodetabek' => $zone['is_jabodetabek'],
            'weight_grams' => max(1, $weightGrams),
            'billable_kg' => $kg,
            'eta' => $this->localizedEta($entry),
            'eta_en' => (string) $entry['eta_en'],
            'eta_id' => (string) $entry['eta_id'],
        ];
    }

    private function determineZoneIndex(Address $address): int
    {
        $city = $address->city;
        $province = $city?->province;

        $cityExt = trim((string) ($city?->external_id ?? ''));
        $cityName = strtolower(trim((string) ($city?->name ?? '')));
        $provinceExt = trim((string) ($province?->external_id ?? ''));
        $provinceName = strtolower(trim((string) ($province?->name ?? '')));

        if (in_array($cityExt, (array) config('shipping.excluded_jabodetabek_city_external_ids', []), true)
            || $cityName === 'kepulauan seribu') {
            return 3;
        }

        $zone0CityExt = (string) config('shipping.zone_0_match.city_external_id', '31.73');
        if ($cityExt === $zone0CityExt || $cityName === 'jakarta barat') {
            $postalCode = trim((string) ($address->postal_code ?? ''));
            $district = strtolower(trim((string) ($address->district ?? '')));

            if ($postalCode !== '' && in_array($postalCode, (array) config('shipping.zone_0_match.postal_codes', []), true)) {
                return 0;
            }

            foreach ((array) config('shipping.zone_0_match.districts', []) as $needle) {
                if ($needle !== '' && str_contains($district, $needle)) {
                    return 0;
                }
            }

            return 1;
        }

        if (in_array($cityExt, (array) config('shipping.zone_1_city_external_ids', []), true)
            || $provinceName === 'dki jakarta') {
            return 1;
        }

        if (in_array($cityExt, (array) config('shipping.zone_2_city_external_ids', []), true)) {
            return 2;
        }

        if (in_array($provinceExt, ['32', '36'], true) || in_array($provinceName, ['jawa barat', 'banten'], true)) {
            if (in_array($cityName, (array) config('shipping.zone_2_city_names', []), true)) {
                return 2;
            }
        }

        $provinceZones = (array) config('shipping.province_zones', []);
        if ($provinceExt !== '' && isset($provinceZones[$provinceExt])) {
            return (int) $provinceZones[$provinceExt];
        }

        $provinceNameZones = (array) config('shipping.province_name_zones', []);
        if ($provinceName !== '' && isset($provinceNameZones[$provinceName])) {
            return (int) $provinceNameZones[$provinceName];
        }

        return 4;
    }

    /**
     * @param  array<string, array{base: int, per_kg: int, eta_en: string, eta_id: string}>  $rawServices
     * @return array<int, array{service: string, cost: int, eta: string, eta_en: string, eta_id: string}>
     */
    private function formatServices(array $rawServices, int $billableKg): array
    {
        $list = [];

        foreach ($rawServices as $serviceName => $entry) {
            $list[] = [
                'service' => (string) $serviceName,
                'cost' => $this->computeRate($entry, $billableKg),
                'eta' => $this->localizedEta($entry),
                'eta_en' => (string) $entry['eta_en'],
                'eta_id' => (string) $entry['eta_id'],
            ];
        }

        return $list;
    }

    /**
     * @param  array{base: int, per_kg: int}  $entry
     */
    private function computeRate(array $entry, int $billableKg): int
    {
        return (int) $entry['base'] + max(0, $billableKg - 1) * (int) $entry['per_kg'];
    }

    /**
     * @param  array{eta_en: string, eta_id: string}  $entry
     */
    private function localizedEta(array $entry): string
    {
        return app()->getLocale() === 'id' ? (string) $entry['eta_id'] : (string) $entry['eta_en'];
    }
}
