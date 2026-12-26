<?php

namespace App\Support;

use App\Mail\NewOrderAdminNotification;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Contracts\Mail\Mailer;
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
     * Resolve the effective From address and name.
     *
     * @param  array<string, string>  $settings
     * @return array{address: string, name: string}
     */
    private static function resolveFrom(array $settings): array
    {
        $fromAddress = trim((string) ($settings['mail_from_address'] ?? ''));
        if ($fromAddress === '' || ! filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            $username = trim((string) ($settings['mail_username'] ?? ''));
            $fromAddress = filter_var($username, FILTER_VALIDATE_EMAIL)
                ? $username
                : (string) config('mail.from.address', 'no-reply@nutritionshop4me.com');
        }

        $fromName = trim((string) ($settings['mail_from_name'] ?? ''));
        if ($fromName === '') {
            $fromName = (string) ($settings['store_name'] ?? config('mail.from.name', 'NUTRITION SHOP'));
        }

        return ['address' => $fromAddress, 'name' => $fromName];
    }

    /**
     * Build a runtime Mailer if Admin SMTP/Sendmail settings are configured; otherwise null (use default Mail facade).
     *
     * @param  array<string, string>  $settings
     * @return array{mailer: ?Mailer, driver_label: string, error: ?string}
     */
    private static function resolveTransport(array $settings): array
    {
        $driver = strtolower(trim((string) ($settings['mail_driver'] ?? 'env')));

        if ($driver === 'smtp') {
            $host = trim((string) ($settings['mail_host'] ?? ''));
            $port = (int) ($settings['mail_port'] ?? 465);
            $enc = strtolower(trim((string) ($settings['mail_encryption'] ?? 'ssl')));
            $username = trim((string) ($settings['mail_username'] ?? ''));
            $password = (string) ($settings['mail_password'] ?? '');

            if ($host === '') {
                return [
                    'mailer' => null,
                    'driver_label' => 'smtp',
                    'error' => 'يرجى إدخال عنوان خادم الـ SMTP (مثل smtp.hostinger.com أو smtp.gmail.com).',
                ];
            }

            $scheme = match ($enc) {
                'ssl' => 'smtps',
                'tls' => 'smtp',
                default => null,
            };

            $from = self::resolveFrom($settings);

            $mailer = Mail::build([
                'transport' => 'smtp',
                'scheme' => $scheme,
                'host' => $host,
                'port' => $port > 0 ? $port : 465,
                'username' => $username !== '' ? $username : null,
                'password' => $password !== '' ? $password : null,
                'timeout' => 12,
                'from' => $from,
            ]);

            return [
                'mailer' => $mailer,
                'driver_label' => "smtp ({$host}:{$port})",
                'error' => null,
            ];
        }

        if ($driver === 'sendmail') {
            $from = self::resolveFrom($settings);
            $mailer = Mail::build([
                'transport' => 'sendmail',
                'path' => (string) config('mail.mailers.sendmail.path', '/usr/sbin/sendmail -bs -i'),
                'from' => $from,
            ]);

            return [
                'mailer' => $mailer,
                'driver_label' => 'sendmail',
                'error' => null,
            ];
        }

        $envMailer = (string) config('mail.default', 'log');

        return [
            'mailer' => null,
            'driver_label' => $envMailer,
            'error' => null,
        ];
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

        $transport = self::resolveTransport($settings);
        if ($transport['error'] !== null) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => $transport['error'],
            ];
        }

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';
        $from = self::resolveFrom($settings);
        $mailable = (new NewOrderAdminNotification($order, $storeName))
            ->from($from['address'], $from['name']);

        try {
            if ($transport['mailer'] !== null) {
                $transport['mailer']->to($recipients)->send($mailable);
            } else {
                Mail::to($recipients)->send($mailable);
            }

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
        $transport = self::resolveTransport($settings);
        $mailerLabel = $transport['driver_label'];

        if (empty($recipients)) {
            return [
                'sent' => false,
                'recipients' => [],
                'log' => 'يرجى إدخال بريد إلكتروني صحيح واحد على الأقل.',
                'mailer' => $mailerLabel,
            ];
        }

        if ($transport['error'] !== null) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => $transport['error'],
                'mailer' => $mailerLabel,
            ];
        }

        // Prevent false positive when server .env is still on MAIL_MAILER=log (outside automated tests)
        if ($transport['mailer'] === null && $mailerLabel === 'log' && ! app()->runningUnitTests()) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => 'السيرفر حالياً على وضع MAIL_MAILER=log (يكتب الإيميل في اللوج فقط ولا يرسله). اختر "SMTP" أو "Sendmail" من إعدادات الإرسال بالأعلى وأدخل بيانات البريد ثم اضغط اختبار مرة أخرى.',
                'mailer' => $mailerLabel,
            ];
        }

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';
        $from = self::resolveFrom($settings);
        $body = "✅ رسالة اختبار إشعارات الطلبات الجديدة — {$storeName}\n\n"
            ."تم ربط البريد الإلكتروني بنجاح لاستقبال إشعارات الطلبات الجديدة تلقائياً.\n"
            .'المستلمون: '.implode(', ', $recipients)."\n"
            .'الوقت: '.now()->format('Y-m-d H:i:s')."\n";

        $callback = function ($message) use ($recipients, $storeName, $from) {
            $message->from($from['address'], $from['name'])
                ->to($recipients)
                ->subject("✅ اختبار إشعارات الطلبات — {$storeName}");
        };

        try {
            if ($transport['mailer'] !== null) {
                $transport['mailer']->raw($body, $callback);
            } else {
                Mail::raw($body, $callback);
            }

            return [
                'sent' => true,
                'recipients' => $recipients,
                'log' => 'تم إرسال إيميل الاختبار بنجاح إلى: '.implode(', ', $recipients)." ({$mailerLabel})",
                'mailer' => $mailerLabel,
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'recipients' => $recipients,
                'log' => 'فشل إرسال الإيميل: '.$e->getMessage(),
                'mailer' => $mailerLabel,
            ];
        }
    }
}
