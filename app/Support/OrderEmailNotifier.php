<?php

namespace App\Support;

use App\Mail\NewOrderAdminNotification;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Mail;

final class OrderEmailNotifier
{
    /**
     * Parse a comma, semicolon, or newline separated string of emails into valid unique addresses.
     *
     * @return list<string>
     */
    public static function parseRecipients(?string $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
        $valid = [];

        foreach ($parts as $part) {
            $email = strtolower(trim($part));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && ! in_array($email, $valid, true)) {
                $valid[] = $email;
            }
        }

        return $valid;
    }

    /**
     * Send new order notification email to all configured admin recipient emails.
     *
     * @return array{sent: bool, recipients: list<string>, log: string}
     */
    public static function notifyNewOrder(Order $order): array
    {
        $settings = StoreSetting::allResolved();
        $enabled = ($settings['admin_email_notify_enabled'] ?? '1') === '1';
        $recipients = self::parseRecipients($settings['admin_email_notify_recipients'] ?? '');

        if (! $enabled) {
            return [
                'sent' => false,
                'recipients' => [],
                'log' => 'Admin email notifications are disabled.',
            ];
        }

        if (empty($recipients)) {
            return [
                'sent' => false,
                'recipients' => [],
                'log' => 'No valid recipient email addresses configured.',
            ];
        }

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';

        try {
            Mail::to($recipients)->send(new NewOrderAdminNotification($order, $storeName));

            return [
                'sent' => true,
                'recipients' => $recipients,
                'log' => 'Email notification sent to '.count($recipients).' recipient(s): '.implode(', ', $recipients),
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => 'Email dispatch failed: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Send a test notification email to the specified (or configured) recipients.
     *
     * @return array{sent: bool, recipients: list<string>, log: string, mailer: string}
     */
    public static function sendTestEmail(?string $overrideRecipients = null): array
    {
        $settings = StoreSetting::allResolved();
        $raw = ($overrideRecipients !== null && trim($overrideRecipients) !== '')
            ? $overrideRecipients
            : ($settings['admin_email_notify_recipients'] ?? '');

        $recipients = self::parseRecipients($raw);
        $mailer = (string) config('mail.default', 'log');

        if (empty($recipients)) {
            return [
                'sent' => false,
                'recipients' => [],
                'log' => 'يرجى إدخال بريد إلكتروني صحيح واحد على الأقل.',
                'mailer' => $mailer,
            ];
        }

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';

        try {
            Mail::raw(
                "✅ رسالة اختبار إشعارات الطلبات الجديدة — {$storeName}\n\n"
                ."تم ربط البريد الإلكتروني بنجاح لاستقبال إشعارات الطلبات الجديدة تلقائياً.\n"
                .'المستلمون: '.implode(', ', $recipients)."\n"
                .'الوقت: '.now()->format('Y-m-d H:i:s')."\n",
                function ($message) use ($recipients, $storeName) {
                    $message->to($recipients)
                        ->subject("✅ اختبار إشعارات الطلبات — {$storeName}");
                }
            );

            return [
                'sent' => true,
                'recipients' => $recipients,
                'log' => "تم إرسال إيميل الاختبار بنجاح إلى: ".implode(', ', $recipients)." (Mailer: {$mailer})",
                'mailer' => $mailer,
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => 'فشل إرسال الإيميل: '.$e->getMessage(),
                'mailer' => $mailer,
            ];
        }
    }
}
