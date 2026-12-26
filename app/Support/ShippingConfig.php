<?php

namespace App\Support;

use App\Models\StoreSetting;

final class ShippingConfig
{
    public const SETTING_KEY = 'shipping_config_json';

    /** @var list<string> */
    public const ALL_PAYMENT_METHODS = [
        'cod',
        'instapay',
        'vodafone_cash',
        'whatsapp',
    ];

    /**
     * Default 4 Egyptian shipping zones.
     *
     * @return list<array{
     *     key: string,
     *     name_en: string,
     *     name_ar: string,
     *     shipping_fee: float,
     *     payment_methods: list<string>
     * }>
     */
    public static function defaultZones(): array
    {
        return [
            [
                'key' => 'cairo',
                'name_en' => 'Cairo',
                'name_ar' => 'القاهرة',
                'shipping_fee' => 60.0,
                'payment_methods' => self::ALL_PAYMENT_METHODS,
            ],
            [
                'key' => 'giza',
                'name_en' => 'Giza',
                'name_ar' => 'الجيزة',
                'shipping_fee' => 65.0,
                'payment_methods' => self::ALL_PAYMENT_METHODS,
            ],
            [
                'key' => 'delta',
                'name_en' => 'Delta & Canal',
                'name_ar' => 'محافظات الدلتا والقناة',
                'shipping_fee' => 85.0,
                'payment_methods' => self::ALL_PAYMENT_METHODS,
            ],
            [
                'key' => 'upper_egypt',
                'name_en' => 'Upper Egypt',
                'name_ar' => 'محافظات الصعيد',
                'shipping_fee' => 110.0,
                'payment_methods' => self::ALL_PAYMENT_METHODS,
            ],
        ];
    }

    /**
     * Default 27 Egyptian governorates mapped to the 4 zones.
     *
     * @return list<array{
     *     name_en: string,
     *     name_ar: string,
     *     zone: string,
     *     custom_shipping_fee: ?float,
     *     custom_payment_methods: ?list<string>,
     *     is_active: bool
     * }>
     */
    public static function defaultGovernorates(): array
    {
        $rows = [
            // Cairo
            ['Cairo', 'القاهرة', 'cairo'],

            // Giza
            ['Giza', 'الجيزة', 'giza'],

            // Delta & Canal
            ['Alexandria', 'الإسكندرية', 'delta'],
            ['Qalyubia', 'القليوبية', 'delta'],
            ['Dakahlia', 'الدقهلية', 'delta'],
            ['Sharqia', 'الشرقية', 'delta'],
            ['Gharbia', 'الغربية', 'delta'],
            ['Monufia', 'المنوفية', 'delta'],
            ['Beheira', 'البحيرة', 'delta'],
            ['Kafr El Sheikh', 'كفر الشيخ', 'delta'],
            ['Damietta', 'دمياط', 'delta'],
            ['Port Said', 'بورسعيد', 'delta'],
            ['Ismailia', 'الإسماعيلية', 'delta'],
            ['Suez', 'السويس', 'delta'],
            ['Matrouh', 'مطروح', 'delta'],
            ['North Sinai', 'شمال سيناء', 'delta'],
            ['South Sinai', 'جنوب سيناء', 'delta'],

            // Upper Egypt
            ['Fayoum', 'الفيوم', 'upper_egypt'],
            ['Beni Suef', 'بني سويف', 'upper_egypt'],
            ['Minya', 'المنيا', 'upper_egypt'],
            ['Assiut', 'أسيوط', 'upper_egypt'],
            ['Sohag', 'سوهاج', 'upper_egypt'],
            ['Qena', 'قنا', 'upper_egypt'],
            ['Luxor', 'الأقصر', 'upper_egypt'],
            ['Aswan', 'أسوان', 'upper_egypt'],
            ['Red Sea', 'البحر الأحمر', 'upper_egypt'],
            ['New Valley', 'الوادي الجديد', 'upper_egypt'],
        ];

        return array_map(static fn (array $row) => [
            'name_en' => $row[0],
            'name_ar' => $row[1],
            'zone' => $row[2],
            'custom_shipping_fee' => null,
            'custom_payment_methods' => null,
            'is_active' => true,
        ], $rows);
    }

    /**
     * Resolve stored shipping configuration merged with defaults.
     *
     * @return array{
     *     zones: list<array<string, mixed>>,
     *     governorates: list<array<string, mixed>>
     * }
     */
    public static function resolve(): array
    {
        $raw = null;
        try {
            $raw = StoreSetting::query()->where('key', self::SETTING_KEY)->value('value');
        } catch (\Throwable) {
            $raw = null;
        }

        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return [
                'zones' => self::defaultZones(),
                'governorates' => self::defaultGovernorates(),
            ];
        }

        return self::normalize($decoded);
    }

    /**
     * Normalize & sanitize incoming shipping config payload.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     zones: list<array<string, mixed>>,
     *     governorates: list<array<string, mixed>>
     * }
     */
    public static function normalize(array $input): array
    {
        $defaultZones = self::defaultZones();
        $incomingZonesByKey = [];
        foreach ((array) ($input['zones'] ?? []) as $z) {
            if (is_array($z) && ! empty($z['key'])) {
                $incomingZonesByKey[(string) $z['key']] = $z;
            }
        }

        $zones = [];
        $validZoneKeys = [];
        foreach ($defaultZones as $dz) {
            $key = $dz['key'];
            $validZoneKeys[] = $key;
            $iz = $incomingZonesByKey[$key] ?? [];

            $fee = isset($iz['shipping_fee']) && is_numeric($iz['shipping_fee'])
                ? max(0.0, round((float) $iz['shipping_fee'], 2))
                : $dz['shipping_fee'];

            $methods = isset($iz['payment_methods']) && is_array($iz['payment_methods'])
                ? self::sanitizePaymentMethods($iz['payment_methods'])
                : $dz['payment_methods'];

            if (empty($methods)) {
                $methods = ['cod'];
            }

            $zones[] = [
                'key' => $key,
                'name_en' => $dz['name_en'],
                'name_ar' => $dz['name_ar'],
                'shipping_fee' => $fee,
                'payment_methods' => $methods,
            ];
        }

        $incomingGovsByName = [];
        foreach ((array) ($input['governorates'] ?? []) as $g) {
            if (is_array($g) && ! empty($g['name_en'])) {
                $incomingGovsByName[strtolower(trim((string) $g['name_en']))] = $g;
            }
        }

        $governorates = [];
        foreach (self::defaultGovernorates() as $dg) {
            $lookup = strtolower($dg['name_en']);
            $ig = $incomingGovsByName[$lookup] ?? [];

            $zone = isset($ig['zone']) && in_array((string) $ig['zone'], $validZoneKeys, true)
                ? (string) $ig['zone']
                : $dg['zone'];

            $customFee = null;
            if (array_key_exists('custom_shipping_fee', $ig) && $ig['custom_shipping_fee'] !== null && $ig['custom_shipping_fee'] !== '' && is_numeric($ig['custom_shipping_fee'])) {
                $customFee = max(0.0, round((float) $ig['custom_shipping_fee'], 2));
            }

            $customMethods = null;
            if (array_key_exists('custom_payment_methods', $ig) && is_array($ig['custom_payment_methods'])) {
                $sanitized = self::sanitizePaymentMethods($ig['custom_payment_methods']);
                $customMethods = ! empty($sanitized) ? $sanitized : null;
            }

            $isActive = array_key_exists('is_active', $ig) ? (bool) $ig['is_active'] : true;

            $governorates[] = [
                'name_en' => $dg['name_en'],
                'name_ar' => $dg['name_ar'],
                'zone' => $zone,
                'custom_shipping_fee' => $customFee,
                'custom_payment_methods' => $customMethods,
                'is_active' => $isActive,
            ];
        }

        return [
            'zones' => $zones,
            'governorates' => $governorates,
        ];
    }

    /**
     * Save shipping configuration to StoreSetting and flush storefront bootstrap cache.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     zones: list<array<string, mixed>>,
     *     governorates: list<array<string, mixed>>
     * }
     */
    public static function save(array $input): array
    {
        $normalized = self::normalize($input);

        StoreSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'value' => json_encode($normalized, JSON_UNESCAPED_UNICODE),
                'group' => 'shipping',
            ]
        );

        StoreBootstrapData::forget();

        return $normalized;
    }

    /**
     * Build resolved storefront payload with effective fee & payment methods per governorate.
     *
     * @param  array<string, string>|null  $settings
     * @return array{
     *     zones: list<array<string, mixed>>,
     *     governorates: list<array<string, mixed>>
     * }
     */
    public static function storefrontPayload(?array $settings = null): array
    {
        $settings ??= StoreSetting::allResolved();
        $config = self::resolve();
        $zonesByKey = [];
        foreach ($config['zones'] as $z) {
            $zonesByKey[$z['key']] = $z;
        }

        $resolvedGovs = [];
        foreach ($config['governorates'] as $g) {
            $zone = $zonesByKey[$g['zone']] ?? null;
            $effectiveFee = $g['custom_shipping_fee'] !== null
                ? (float) $g['custom_shipping_fee']
                : ($zone ? (float) $zone['shipping_fee'] : (float) ($settings['flat_shipping_fee'] ?? 75));

            $rawMethods = $g['custom_payment_methods'] !== null
                ? $g['custom_payment_methods']
                : ($zone ? $zone['payment_methods'] : self::ALL_PAYMENT_METHODS);

            $effectiveMethods = self::filterByGlobalSettings($rawMethods, $settings);

            $resolvedGovs[] = [
                'name_en' => $g['name_en'],
                'name_ar' => $g['name_ar'],
                'zone' => $g['zone'],
                'zone_name_en' => $zone['name_en'] ?? $g['zone'],
                'zone_name_ar' => $zone['name_ar'] ?? $g['zone'],
                'is_active' => (bool) $g['is_active'],
                'effective_shipping_fee' => $effectiveFee,
                'effective_payment_methods' => $effectiveMethods,
                'has_custom_fee' => $g['custom_shipping_fee'] !== null,
                'has_custom_payment_methods' => $g['custom_payment_methods'] !== null,
            ];
        }

        return [
            'zones' => $config['zones'],
            'governorates' => $resolvedGovs,
        ];
    }

    /**
     * Resolve authoritative shipping fee and allowed payment methods for a given governorate name.
     *
     * @param  array<string, string>|null  $settings
     * @return array{
     *     matched: bool,
     *     is_active: bool,
     *     zone_key: ?string,
     *     shipping_fee: float,
     *     payment_methods: list<string>
     * }
     */
    public static function resolveForGovernorate(string $governorate, ?array $settings = null): array
    {
        $settings ??= StoreSetting::allResolved();
        $needle = mb_strtolower(trim($governorate));
        $payload = self::storefrontPayload($settings);

        foreach ($payload['governorates'] as $g) {
            if (
                mb_strtolower($g['name_en']) === $needle
                || mb_strtolower($g['name_ar']) === $needle
            ) {
                return [
                    'matched' => true,
                    'is_active' => (bool) $g['is_active'],
                    'zone_key' => (string) $g['zone'],
                    'shipping_fee' => (float) $g['effective_shipping_fee'],
                    'payment_methods' => $g['effective_payment_methods'],
                ];
            }
        }

        return [
            'matched' => false,
            'is_active' => true,
            'zone_key' => null,
            'shipping_fee' => (float) ($settings['flat_shipping_fee'] ?? 75),
            'payment_methods' => self::filterByGlobalSettings(self::ALL_PAYMENT_METHODS, $settings),
        ];
    }

    /**
     * Determine whether an order qualifies for free shipping by amount OR item count.
     *
     * @param  array<string, string>|null  $settings
     */
    public static function qualifiesForFreeShipping(float $afterDiscount, int $totalItemQty, ?array $settings = null): bool
    {
        $settings ??= StoreSetting::allResolved();

        $byAmountEnabled = ($settings['free_shipping_by_amount_enabled'] ?? '1') === '1';
        $amountThreshold = (float) ($settings['free_shipping_threshold'] ?? 2500);
        if ($byAmountEnabled && $amountThreshold > 0 && $afterDiscount >= $amountThreshold) {
            return true;
        }

        $byQtyEnabled = ($settings['free_shipping_by_qty_enabled'] ?? '0') === '1';
        $minQty = (int) ($settings['free_shipping_min_qty'] ?? 3);
        if ($byQtyEnabled && $minQty > 0 && $totalItemQty >= $minQty) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $methods
     * @return list<string>
     */
    private static function sanitizePaymentMethods(array $methods): array
    {
        $clean = [];
        foreach ($methods as $m) {
            $key = strtolower(trim((string) $m));
            if (in_array($key, self::ALL_PAYMENT_METHODS, true) && ! in_array($key, $clean, true)) {
                $clean[] = $key;
            }
        }

        return $clean;
    }

    /**
     * Intersect zone/governorate payment methods with global InstaPay / Vodafone Cash toggles.
     *
     * @param  list<string>  $methods
     * @param  array<string, string>  $settings
     * @return list<string>
     */
    private static function filterByGlobalSettings(array $methods, array $settings): array
    {
        $instapayEnabled = ($settings['instapay_enabled'] ?? '1') === '1';
        $vodafoneEnabled = ($settings['vodafone_cash_enabled'] ?? '1') === '1';

        $filtered = [];
        foreach ($methods as $m) {
            if ($m === 'instapay' && ! $instapayEnabled) {
                continue;
            }
            if ($m === 'vodafone_cash' && ! $vodafoneEnabled) {
                continue;
            }
            $filtered[] = $m;
        }

        return ! empty($filtered) ? $filtered : ['cod'];
    }
}
