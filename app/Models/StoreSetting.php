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
            'free_shipping_by_amount_enabled' => '1',
            'free_shipping_threshold' => '2500',
            'free_shipping_by_qty_enabled' => '0',
            'free_shipping_min_qty' => '3',
            'free_shaker_threshold' => '3500',
            'flat_shipping_fee' => '75',
            'shipping_badge' => 'All Egypt Fast Shipping',
            'announcement_bar' => '',
            'instapay_enabled' => '1',
            'instapay_handle' => '',
            'instapay_name' => '',
            'vodafone_cash_enabled' => '1',
            'vodafone_cash_number' => '',
            'vodafone_cash_name' => '',
            'payment_instructions_ar' => 'بعد التحويل، ارفع صورة إيصال التحويل أو اسكرين شوت وسيتم تأكيد طلبك فوراً.',
            'payment_instructions_en' => 'After transferring, upload your transfer screenshot/receipt and our team will verify your order immediately.',
            'admin_whatsapp_notify_enabled' => '1',
            'admin_whatsapp_notify_number' => '201228288658',
            'admin_whatsapp_provider' => 'none',
            'admin_whatsapp_api_key' => '',
            'admin_whatsapp_instance_id' => '',
            'admin_whatsapp_webhook_url' => '',
            'admin_email_notify_enabled' => '1',
            'admin_email_notify_recipients' => '',
            'mail_driver' => 'env',
            'mail_api_key' => '',
            'mail_host' => '',
            'mail_port' => '465',
            'mail_encryption' => 'ssl',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => '',
            'mail_from_name' => 'NUTRITION SHOP',
            'ga4_measurement_id' => '',
            'gtm_container_id' => '',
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
