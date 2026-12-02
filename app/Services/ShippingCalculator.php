<?php

namespace App\Services;

use App\Models\Marketplace;
use App\Models\User;

class ShippingCalculator
{
    public const METHOD_COD = 'Ambil di lokasi penjual (COD)';
    public const METHOD_REGULAR = 'Kurir Reguler';
    public const METHOD_EXPRESS = 'Kurir Express / Kargo Taktikal';

    public const ZONE_SAME_CITY = 'same_city';
    public const ZONE_SAME_PROVINCE = 'same_province';
    public const ZONE_INTER_PROVINCE = 'inter_province';

    public const MIN_RATE = 0;
    public const MAX_RATE = 500000;

    public static function allMethods(): array
    {
        return [
            self::METHOD_COD,
            self::METHOD_REGULAR,
            self::METHOD_EXPRESS,
        ];
    }

    public static function courierMethods(): array
    {
        return [
            self::METHOD_REGULAR,
            self::METHOD_EXPRESS,
        ];
    }

    public static function defaultRates(): array
    {
        return [
            self::METHOD_REGULAR => [
                self::ZONE_SAME_CITY => 15000,
                self::ZONE_SAME_PROVINCE => 25000,
                self::ZONE_INTER_PROVINCE => 40000,
            ],
            self::METHOD_EXPRESS => [
                self::ZONE_SAME_CITY => 25000,
                self::ZONE_SAME_PROVINCE => 35000,
                self::ZONE_INTER_PROVINCE => 55000,
            ],
        ];
    }

    /**
     * Resolve effective shipping config for a marketplace, merging seller overrides with system defaults.
     */
    public static function resolveMarketplaceConfig(?Marketplace $marketplace): array
    {
        $raw = $marketplace?->shipping_config;
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            $raw = [];
        }

        // Active methods: default to all methods; filter COD out if store disabled COD payment
        $allowedPayments = $marketplace?->payment_methods ?? ['Transfer Bank', 'QRIS', 'COD'];
        $supportsCodPayment = in_array('COD', $allowedPayments, true);

        $methods = $raw['methods'] ?? self::allMethods();
        if (!is_array($methods) || empty($methods)) {
            $methods = self::allMethods();
        }
        $methods = array_values(array_intersect(self::allMethods(), $methods));

        if (!$supportsCodPayment) {
            $methods = array_values(array_filter($methods, fn($m) => $m !== self::METHOD_COD));
        }

        // Ensure at least one valid shipping method is always available
        if (empty($methods)) {
            $methods = [self::METHOD_REGULAR];
        }

        // Rates: merge custom overrides on top of system defaults, clamped to [MIN_RATE, MAX_RATE]
        $defaults = self::defaultRates();
        $customRates = is_array($raw['rates'] ?? null) ? $raw['rates'] : [];
        $rates = [];

        foreach ($defaults as $method => $zoneDefaults) {
            $rates[$method] = [];
            foreach ($zoneDefaults as $zone => $defaultCost) {
                $val = $customRates[$method][$zone] ?? $defaultCost;
                $intVal = is_numeric($val) ? (int) $val : $defaultCost;
                $rates[$method][$zone] = max(self::MIN_RATE, min(self::MAX_RATE, $intVal));
            }
        }

        return [
            'methods' => $methods,
            'rates' => $rates,
        ];
    }

    /**
     * Determine shipping zone based on seller & buyer province/city IDs.
     */
    public static function determineZone(
        ?int $sellerProvId,
        ?int $sellerCityId,
        ?int $buyerProvId,
        ?int $buyerCityId
    ): string {
        if ($sellerCityId && $buyerCityId && $sellerCityId === $buyerCityId) {
            return self::ZONE_SAME_CITY;
        }

        if ($sellerProvId && $buyerProvId) {
            return $sellerProvId === $buyerProvId
                ? self::ZONE_SAME_PROVINCE
                : self::ZONE_INTER_PROVINCE;
        }

        // Fair middle default when either side hasn't completed province/city profile yet
        return self::ZONE_SAME_PROVINCE;
    }

    /**
     * Strictly validate and calculate shipping cost on the backend (never trusts client delivery_cost).
     *
     * @return array{method: string, zone: string, cost: int, is_cod: bool}
     */
    public static function calculate(
        ?Marketplace $marketplace,
        ?User $seller,
        string $deliveryMethod,
        ?int $buyerProvId = null,
        ?int $buyerCityId = null
    ): array {
        $config = self::resolveMarketplaceConfig($marketplace);

        if (!in_array($deliveryMethod, $config['methods'], true)) {
            abort(422, 'Metode pengiriman "' . $deliveryMethod . '" tidak tersedia atau dinonaktifkan oleh toko ini.');
        }

        $isCod = ($deliveryMethod === self::METHOD_COD);
        $sellerProvId = $seller?->id_provinsi ? (int) $seller->id_provinsi : null;
        $sellerCityId = $seller?->id_kota ? (int) $seller->id_kota : null;

        $zone = self::determineZone($sellerProvId, $sellerCityId, $buyerProvId, $buyerCityId);
        $cost = $isCod ? 0 : (int) ($config['rates'][$deliveryMethod][$zone] ?? self::defaultRates()[$deliveryMethod][$zone] ?? 25000);

        return [
            'method' => $deliveryMethod,
            'zone' => $zone,
            'cost' => $cost,
            'is_cod' => $isCod,
        ];
    }
}
