<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Default store configuration values.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'store_name' => 'NUTRITION SHOP',
            'tagline' => 'Strength Starts Here',
            'tagline_ar' => 'القوة تبدأ من هنا',
            'phone' => '+20 122 828 8658',
            'whatsapp' => '201228288658',
            'currency' => 'EGP',
            'free_shipping_threshold' => '2500',
            'free_shaker_threshold' => '3500',
            'flat_shipping_fee' => '75',
            'shipping_badge' => 'All Egypt Fast Shipping',
            'announcement_bar' => '',
        ];
    }

    /**
     * Get all store settings merged with defaults.
     *
     * @return array<string, string>
     */
    public static function allResolved(): array
    {
        $defaults = self::defaults();

        try {
            $stored = self::query()->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return $defaults;
        }

        $merged = $defaults;
        foreach ($stored as $k => $v) {
            if ($v !== null) {
                $merged[$k] = (string) $v;
            }
        }

        return $merged;
    }
}
