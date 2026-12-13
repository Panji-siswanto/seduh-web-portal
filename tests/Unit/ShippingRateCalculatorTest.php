<?php

namespace Tests\Unit;

use App\Contracts\ShippingRateProvider;
use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use App\Services\ShippingRateCalculator;
use Tests\TestCase;

class ShippingRateCalculatorTest extends TestCase
{
    private function makeAddress(
        string $provinceName,
        string $provinceExternalId,
        string $cityName,
        string $cityExternalId,
        string $district = 'Central',
        string $postalCode = '10000',
        string $cityType = 'kota'
    ): Address {
        $province = new Province([
            'name' => $provinceName,
            'external_id' => $provinceExternalId,
        ]);

        $city = new City([
            'name' => $cityName,
            'type' => $cityType,
            'external_id' => $cityExternalId,
        ]);
        $city->setRelation('province', $province);

        $address = new Address([
            'district' => $district,
            'postal_code' => $postalCode,
        ]);
        $address->setRelation('city', $city);

        return $address;
    }

    public function test_origin_is_configured_as_binus_kampus_anggrek(): void
    {
        $calculator = app(ShippingRateProvider::class);
        $this->assertInstanceOf(ShippingRateCalculator::class, $calculator);

        $origin = $calculator->origin();
        $this->assertSame('BINUS Kampus Anggrek', $origin['name']);
        $this->assertSame('Kota Jakarta Barat', $origin['city']);
        $this->assertSame('DKI Jakarta', $origin['province']);
        $this->assertSame('11530', $origin['postal_code']);
    }

    public function test_rates_scale_monotonically_across_all_8_distance_zones_from_binus_anggrek(): void
    {
        $calculator = app(ShippingRateProvider::class);

        $zoneAddresses = [
            0 => $this->makeAddress('DKI Jakarta', '31', 'Jakarta Barat', '31.73', 'Kebon Jeruk', '11530'),
            1 => $this->makeAddress('DKI Jakarta', '31', 'Jakarta Selatan', '31.74', 'Kebayoran Baru', '12110'),
            2 => $this->makeAddress('Banten', '36', 'Tangerang Selatan', '36.74', 'Serpong', '15310'),
            3 => $this->makeAddress('Jawa Barat', '32', 'Bandung', '32.73', 'Coblong', '40132'),
            4 => $this->makeAddress('Jawa Timur', '35', 'Surabaya', '35.78', 'Gubeng', '60281'),
            5 => $this->makeAddress('Bali', '51', 'Denpasar', '51.71', 'Denpasar Selatan', '80226'),
            6 => $this->makeAddress('Kalimantan Timur', '64', 'Balikpapan', '64.71', 'Balikpapan Kota', '76111'),
            7 => $this->makeAddress('Papua', '91', 'Jayapura', '91.71', 'Abepura', '99351'),
        ];

        $previousRate = 0;

        foreach ($zoneAddresses as $expectedZone => $address) {
            $zone = $calculator->resolveZone($address);
            $this->assertSame($expectedZone, $zone['zone']);
            $this->assertSame($expectedZone <= 2, $zone['is_jabodetabek']);

            $quote = $calculator->quote($address, 'JNE', 'REG', 350);
            $this->assertNotNull($quote);
            $this->assertGreaterThan($previousRate, $quote['cost'], "Zone {$expectedZone} JNE REG must exceed previous zone.");
            $previousRate = $quote['cost'];
        }
    }

    public function test_weight_is_rounded_up_to_whole_kg_and_multi_kg_rates_apply_per_kg_increment(): void
    {
        $calculator = app(ShippingRateProvider::class);
        $surabaya = $this->makeAddress('Jawa Timur', '35', 'Surabaya', '35.78', 'Gubeng', '60281');

        $this->assertSame(1, $calculator->billableKg(350));
        $this->assertSame(1, $calculator->billableKg(1000));
        $this->assertSame(2, $calculator->billableKg(1001));
        $this->assertSame(3, $calculator->billableKg(2100));

        // Zone 4 JNE REG: base = 22,000, per_kg = 20,000
        $quote1kg = $calculator->quote($surabaya, 'JNE', 'REG', 1000);
        $quote2kg = $calculator->quote($surabaya, 'JNE', 'REG', 1001);
        $quote3kg = $calculator->quote($surabaya, 'JNE', 'REG', 2800);

        $this->assertSame(1, $quote1kg['billable_kg']);
        $this->assertSame(22000, $quote1kg['cost']);

        $this->assertSame(2, $quote2kg['billable_kg']);
        $this->assertSame(42000, $quote2kg['cost']);

        $this->assertSame(3, $quote3kg['billable_kg']);
        $this->assertSame(62000, $quote3kg['cost']);
    }

    public function test_jabodetabek_only_services_and_express_limits_are_enforced_by_zone(): void
    {
        $calculator = app(ShippingRateProvider::class);

        $binus = $this->makeAddress('DKI Jakarta', '31', 'Jakarta Barat', '31.73', 'Kebon Jeruk', '11530');
        $kepSeribu = $this->makeAddress('DKI Jakarta', '31', 'Kepulauan Seribu', '31.01', 'Kepulauan Seribu Selatan', '14510', 'kabupaten');
        $bandung = $this->makeAddress('Jawa Barat', '32', 'Bandung', '32.73', 'Coblong', '40132');
        $papua = $this->makeAddress('Papua', '91', 'Jayapura', '91.71', 'Abepura', '99351');

        // GrabExpress + Same Day available in Zone 0 (BINUS Anggrek)
        $this->assertSame(12000, $calculator->quote($binus, 'GrabExpress', 'Same Day', 500)['cost']);
        $this->assertSame(18000, $calculator->quote($binus, 'GrabExpress', 'Instant', 500)['cost']);
        $this->assertSame(18000, $calculator->quote($binus, 'JNE', 'Same Day', 500)['cost']);

        // Kepulauan Seribu excluded from Jabodetabek motorcycle Same Day / GrabExpress
        $this->assertNull($calculator->quote($kepSeribu, 'GrabExpress', 'Same Day', 500));
        $this->assertNull($calculator->quote($kepSeribu, 'JNE', 'Same Day', 500));
        $this->assertSame(15000, $calculator->quote($kepSeribu, 'JNE', 'REG', 500)['cost']);

        // Zone 3 (Bandung): GrabExpress & Same Day blocked, JNE REG & YES allowed
        $this->assertNull($calculator->quote($bandung, 'GrabExpress', 'Same Day', 500));
        $this->assertNull($calculator->quote($bandung, 'JNE', 'Same Day', 500));
        $this->assertSame(28000, $calculator->quote($bandung, 'JNE', 'YES', 500)['cost']);

        // Zone 7 (Papua): JNE REG / J&T REG only (no YES or Same Day)
        $this->assertNull($calculator->quote($papua, 'JNE', 'YES', 500));
        $this->assertNull($calculator->quote($papua, 'GrabExpress', 'Instant', 500));
        $this->assertSame(68000, $calculator->quote($papua, 'JNE', 'REG', 500)['cost']);
    }
}
