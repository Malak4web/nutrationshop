<?php

namespace App\Support;

use App\Mail\NewOrderAdminNotification;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Http;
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
    private static function resolveFrom(array $settings, ?string $fallbackEmail = null): array
    {
        $fromAddress = trim((string) ($settings['mail_from_address'] ?? ''));
        if ($fromAddress === '' || ! filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            $username = trim((string) ($settings['mail_username'] ?? ''));
            if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
                $fromAddress = $username;
            } elseif ($fallbackEmail && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
                $fromAddress = $fallbackEmail;
            } else {
                $fromAddress = (string) config('mail.from.address', 'no-reply@nutritionshop4me.com');
            }
        }

        $fromName = trim((string) ($settings['mail_from_name'] ?? ''));
        if ($fromName === '') {
            $fromName = (string) ($settings['store_name'] ?? config('mail.from.name', 'NUTRITION SHOP'));
        }

        return ['address' => $fromAddress, 'name' => $fromName];
    }

    /**
     * Send email via Brevo HTTP API (Free 300 emails/day, single API key, no SMTP needed).
     *
     * @param  list<string>  $recipients
     * @param  array<string, string>  $settings
     * @return array{sent: bool, log: string}
     */
    private static function sendViaBrevo(array $recipients, string $subject, string $htmlContent, array $settings): array
    {
        $apiKey = trim((string) ($settings['mail_api_key'] ?? ''));
        if ($apiKey === '') {
            return ['sent' => false, 'log' => 'يرجى إدخال مفتاح Brevo API Key أولاً.'];
        }

        $from = self::resolveFrom($settings, $recipients[0] ?? null);

        try {
            $res = Http::timeout(10)
                ->withHeaders([
                    'api-key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => [
                        'name' => $from['name'],
                        'email' => $from['address'],
                    ],
                    'to' => array_map(static fn (string $email) => ['email' => $email], $recipients),
                    'subject' => $subject,
                    'htmlContent' => $htmlContent,
                ]);

            if ($res->successful()) {
                return [
                    'sent' => true,
                    'log' => 'تم الإرسال بنجاح عبر Brevo إلى: '.implode(', ', $recipients),
                ];
            }

            $errMsg = $res->json('message') ?: "Brevo HTTP {$res->status()}";

            return ['sent' => false, 'log' => "فشل Brevo: {$errMsg}"];
        } catch (\Throwable $e) {
            return ['sent' => false, 'log' => 'خطأ اتصال بـ Brevo: '.$e->getMessage()];
        }
    }

    /**
     * Send email via Resend HTTP API (Free 3,000 emails/month, single API key, no SMTP needed).
     *
     * @param  list<string>  $recipients
     * @param  array<string, string>  $settings
     * @return array{sent: bool, log: string}
     */
    private static function sendViaResend(array $recipients, string $subject, string $htmlContent, array $settings): array
    {
        $apiKey = trim((string) ($settings['mail_api_key'] ?? ''));
        if ($apiKey === '') {
            return ['sent' => false, 'log' => 'يرجى إدخال مفتاح Resend API Key أولاً.'];
        }

        $customFrom = trim((string) ($settings['mail_from_address'] ?? ''));
        $fromName = trim((string) ($settings['mail_from_name'] ?? '')) ?: ($settings['store_name'] ?? 'NUTRITION SHOP');
        $fromEmail = filter_var($customFrom, FILTER_VALIDATE_EMAIL) ? $customFrom : 'onboarding@resend.dev';

        try {
            $res = Http::timeout(10)
                ->withToken($apiKey)
                ->acceptJson()
                ->post('https://api.resend.com/emails', [
                    'from' => "{$fromName} <{$fromEmail}>",
                    'to' => $recipients,
                    'subject' => $subject,
                    'html' => $htmlContent,
                ]);

            if ($res->successful()) {
                return [
                    'sent' => true,
                    'log' => 'تم الإرسال بنجاح عبر Resend إلى: '.implode(', ', $recipients),
                ];
            }

            $errMsg = $res->json('message') ?: "Resend HTTP {$res->status()}";

            return ['sent' => false, 'log' => "فشل Resend: {$errMsg}"];
        } catch (\Throwable $e) {
            return ['sent' => false, 'log' => 'خطأ اتصال بـ Resend: '.$e->getMessage()];
        }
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

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';
        $driver = strtolower(trim((string) ($settings['mail_driver'] ?? 'env')));

        if (in_array($driver, ['brevo', 'resend'], true)) {
            $order->loadMissing('items');
            $subject = "🛒 طلب جديد #{$order->order_number} — {$order->customer_name} ({$order->governorate}) | {$storeName}";
            $html = view('emails.new-order-admin', [
                'order' => $order,
                'storeName' => $storeName,
                'appUrl' => rtrim((string) config('app.url', ''), '/'),
            ])->render();

            $res = $driver === 'brevo'
                ? self::sendViaBrevo($recipients, $subject, $html, $settings)
                : self::sendViaResend($recipients, $subject, $html, $settings);

            return [
                'sent' => $res['sent'],
                'recipients' => $recipients,
                'log' => $res['log'],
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
        $driver = strtolower(trim((string) ($settings['mail_driver'] ?? 'env')));

        if (empty($recipients)) {
            return [
                'sent' => false,
                'recipients' => [],
                'log' => 'يرجى إدخال بريد إلكتروني صحيح واحد على الأقل.',
                'mailer' => $driver,
            ];
        }

        $storeName = $settings['store_name'] ?? 'NUTRITION SHOP';

        if (in_array($driver, ['brevo', 'resend'], true)) {
            $subject = "✅ اختبار إشعارات الطلبات — {$storeName}";
            $html = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px;background:#F3F5F8;">'
                .'<div style="max-width:520px;margin:0 auto;background:#fff;border-radius:14px;padding:24px;border:1px solid #e2e8f0;">'
                ."<h2 style='margin:0 0 10px;color:#0D0F13;'>✅ تم ربط إشعارات البريد بنجاح — {$storeName}</h2>"
                .'<p style="color:#475569;font-size:14px;line-height:1.7;">ستصلك تفاصيل كل طلب جديد تلقائياً على هذا البريد فور تأكيده من العميل.</p>'
                .'<p style="color:#64748B;font-size:12px;">الوقت: '.now()->format('Y-m-d H:i:s').'</p>'
                .'</div></div>';

            $res = $driver === 'brevo'
                ? self::sendViaBrevo($recipients, $subject, $html, $settings)
                : self::sendViaResend($recipients, $subject, $html, $settings);

            return [
                'sent' => $res['sent'],
                'recipients' => $recipients,
                'log' => $res['log'],
                'mailer' => $driver,
            ];
        }

        $transport = self::resolveTransport($settings);
        $mailerLabel = $transport['driver_label'];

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
                'log' => 'السيرفر حالياً على وضع MAIL_MAILER=log (لا يرسل إيميلات حقيقية). اختر "Brevo" أو "Resend" أو "Sendmail" من الأعلى ثم اضغط اختبار مرة أخرى.',
                'mailer' => $mailerLabel,
            ];
        }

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
