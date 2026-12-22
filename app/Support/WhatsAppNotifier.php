<?php

namespace App\Support;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;

final class WhatsAppNotifier
{
    /**
     * Normalize an Egyptian or international WhatsApp number to digits only (e.g. 2010xxxxxxxx).
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^\d]/', '', (string) $phone) ?: '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '2'.$digits;
        }

        return $digits;
    }

    /**
     * Format a rich order alert message for the Admin WhatsApp.
     */
    public static function formatOrderMessage(Order $order): string
    {
        $order->loadMissing('items');
        $appUrl = rtrim((string) config('app.url', ''), '/');

        $lines = [
            "🛒 *طلب جديد - {$order->order_number}*",
            '━━━━━━━━━━━━━━━━━━',
            "👤 *العميل:* {$order->customer_name}",
            "📞 *الهاتف:* {$order->customer_phone}",
            "📍 *العنوان:* {$order->address} - {$order->city} ({$order->governorate})",
            '💳 *الدفع:* '.strtoupper((string) $order->payment_method),
        ];

        if ($order->payment_reference) {
            $lines[] = "🔢 *مرجع التحويل:* {$order->payment_reference}";
        }
        if ($order->payment_proof_image) {
            $proofUrl = str_starts_with($order->payment_proof_image, 'http')
                ? $order->payment_proof_image
                : $appUrl.$order->payment_proof_image;
            $lines[] = "🧾 *إيصال التحويل:* {$proofUrl}";
        }

        $lines[] = '━━━━━━━━━━━━━━━━━━';
        $lines[] = '📦 *المنتجات:*';

        foreach ($order->items as $item) {
            $optSummary = '';
            if (is_array($item->selected_options) && count($item->selected_options) > 0) {
                $parts = [];
                foreach ($item->selected_options as $opt) {
                    $label = $opt['name_ar'] ?? $opt['name'] ?? '';
                    $val = $opt['value_ar'] ?? $opt['value'] ?? '';
                    if ($label !== '' && $val !== '') {
                        $parts[] = "{$label}: {$val}";
                    }
                }
                if (! empty($parts)) {
                    $optSummary = ' ['.implode(' | ', $parts).']';
                }
            }
            $lines[] = "• {$item->quantity}× {$item->product_name}{$optSummary} — ".number_format((float) $item->line_total, 0).' EGP';
        }

        $lines[] = '━━━━━━━━━━━━━━━━━━';
        if ($order->discount_amount > 0) {
            $lines[] = '🏷️ *الخصم:* -'.number_format((float) $order->discount_amount, 0).' EGP';
        }
        $lines[] = '🚚 *الشحن:* '.($order->shipping_fee > 0 ? number_format((float) $order->shipping_fee, 0).' EGP' : 'مجاني');
        $lines[] = '💰 *الإجمالي:* '.number_format((float) $order->total, 0).' EGP';

        if ($order->notes) {
            $lines[] = "📝 *ملاحظة العميل:* {$order->notes}";
        }

        if ($appUrl !== '') {
            $lines[] = "🔗 *لوحة التحكم:* {$appUrl}/admin";
        }

        return implode("\n", $lines);
    }

    /**
     * Build a direct wa.me URL targeting the admin's configured notification number.
     */
    public static function buildAdminWaLink(Order $order): ?string
    {
        $settings = StoreSetting::allResolved();
        $target = self::normalizePhone($settings['admin_whatsapp_notify_number'] ?: $settings['whatsapp']);
        if ($target === '') {
            return null;
        }

        return 'https://wa.me/'.$target.'?text='.rawurlencode(self::formatOrderMessage($order));
    }

    /**
     * Dispatch automatic background WhatsApp alert to the configured admin number.
     *
     * @return array{sent: bool, provider: string, log: string, wa_url: ?string}
     */
    public static function notifyNewOrder(Order $order): array
    {
        $settings = StoreSetting::allResolved();
        $enabled = ($settings['admin_whatsapp_notify_enabled'] ?? '1') === '1';
        $target = self::normalizePhone($settings['admin_whatsapp_notify_number'] ?: $settings['whatsapp']);
        $provider = strtolower(trim((string) ($settings['admin_whatsapp_provider'] ?? 'none')));
        $message = self::formatOrderMessage($order);
        $waUrl = $target !== '' ? 'https://wa.me/'.$target.'?text='.rawurlencode($message) : null;

        if (! $enabled || $target === '') {
            return [
                'sent' => false,
                'provider' => $provider,
                'log' => 'WhatsApp admin notifications are disabled or target number is empty.',
                'wa_url' => $waUrl,
            ];
        }

        $dispatch = self::sendRawMessage($target, $message, $settings);

        $order->forceFill([
            'whatsapp_notified' => $dispatch['sent'],
            'whatsapp_notify_log' => mb_substr($dispatch['log'], 0, 290),
        ])->save();

        return [
            'sent' => $dispatch['sent'],
            'provider' => $provider,
            'log' => $dispatch['log'],
            'wa_url' => $waUrl,
        ];
    }

    /**
     * Send a raw text message via the configured provider.
     *
     * @param  array<string, string>|null  $overrideSettings
     * @return array{sent: bool, log: string}
     */
    public static function sendRawMessage(string $targetPhone, string $message, ?array $overrideSettings = null): array
    {
        $settings = $overrideSettings ?? StoreSetting::allResolved();
        $target = self::normalizePhone($targetPhone);
        $provider = strtolower(trim((string) ($settings['admin_whatsapp_provider'] ?? 'none')));
        $apiKey = trim((string) ($settings['admin_whatsapp_api_key'] ?? ''));
        $instanceId = trim((string) ($settings['admin_whatsapp_instance_id'] ?? ''));
        $webhookUrl = trim((string) ($settings['admin_whatsapp_webhook_url'] ?? ''));

        if ($target === '') {
            return ['sent' => false, 'log' => 'Missing admin WhatsApp phone number.'];
        }

        if ($provider === '' || $provider === 'none') {
            return ['sent' => false, 'log' => 'Direct wa.me mode active (no automatic API provider configured).'];
        }

        try {
            if ($provider === 'callmebot') {
                if ($apiKey === '') {
                    return ['sent' => false, 'log' => 'CallMeBot API key is not configured.'];
                }
                $res = Http::timeout(6)->get('https://api.callmebot.com/whatsapp.php', [
                    'phone' => '+'.$target,
                    'text' => $message,
                    'apikey' => $apiKey,
                ]);

                return [
                    'sent' => $res->successful(),
                    'log' => $res->successful() ? 'Sent via CallMeBot WhatsApp API' : "CallMeBot HTTP {$res->status()}",
                ];
            }

            if ($provider === 'ultramsg') {
                if ($apiKey === '' || $instanceId === '') {
                    return ['sent' => false, 'log' => 'UltraMsg Instance ID & Token are required.'];
                }
                $res = Http::timeout(6)->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
                    'token' => $apiKey,
                    'to' => '+'.$target,
                    'body' => $message,
                ]);

                return [
                    'sent' => $res->successful(),
                    'log' => $res->successful() ? 'Sent via UltraMsg API' : "UltraMsg HTTP {$res->status()}",
                ];
            }

            if ($provider === 'meta_cloud') {
                if ($apiKey === '' || $instanceId === '') {
                    return ['sent' => false, 'log' => 'Meta Cloud Phone Number ID & Access Token are required.'];
                }
                $res = Http::timeout(6)
                    ->withToken($apiKey)
                    ->post("https://graph.facebook.com/v20.0/{$instanceId}/messages", [
                        'messaging_product' => 'whatsapp',
                        'to' => $target,
                        'type' => 'text',
                        'text' => ['body' => $message],
                    ]);

                return [
                    'sent' => $res->successful(),
                    'log' => $res->successful() ? 'Sent via Meta WhatsApp Cloud API' : "Meta Cloud HTTP {$res->status()}",
                ];
            }

            if ($provider === 'webhook') {
                if ($webhookUrl === '') {
                    return ['sent' => false, 'log' => 'Webhook URL is required.'];
                }
                $req = Http::timeout(6);
                if ($apiKey !== '') {
                    $req = $req->withToken($apiKey);
                }
                $res = $req->post($webhookUrl, [
                    'event' => 'order.created',
                    'to' => $target,
                    'phone' => '+'.$target,
                    'message' => $message,
                ]);

                return [
                    'sent' => $res->successful(),
                    'log' => $res->successful() ? 'Dispatched to WhatsApp Webhook' : "Webhook HTTP {$res->status()}",
                ];
            }

            return ['sent' => false, 'log' => "Unknown provider: {$provider}"];
        } catch (\Throwable $e) {
            return ['sent' => false, 'log' => 'Dispatch error: '.$e->getMessage()];
        }
    }
}
