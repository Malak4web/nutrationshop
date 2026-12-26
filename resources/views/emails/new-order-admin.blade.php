<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلب جديد #{{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#F3F5F8;font-family:Tahoma,Arial,sans-serif;color:#0D0F13;direction:rtl;text-align:right;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:0 auto;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E2E8F0;">
        <tr>
            <td style="background:#0D0F13;padding:24px 28px;color:#FFFFFF;">
                <div style="font-size:12px;color:#FE831C;font-weight:bold;letter-spacing:1px;text-transform:uppercase;">{{ $storeName }}</div>
                <h1 style="margin:6px 0 0;font-size:22px;font-weight:800;">🛒 طلب جديد #{{ $order->order_number }}</h1>
                <div style="margin-top:6px;font-size:12px;color:#CBD5E1;">
                    التاريخ: {{ $order->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i') }}
                </div>
            </td>
        </tr>

        <tr>
            <td style="padding:24px 28px;">
                <h2 style="margin:0 0 12px;font-size:15px;color:#0D0F13;border-bottom:1px solid #E2E8F0;padding-bottom:8px;">بيانات العميل والتوصيل</h2>
                <table width="100%" cellpadding="6" cellspacing="0" style="font-size:13px;color:#334155;">
                    <tr>
                        <td style="width:140px;font-weight:bold;color:#64748B;">الاسم:</td>
                        <td style="font-weight:bold;color:#0D0F13;">{{ $order->customer_name }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">رقم الهاتف:</td>
                        <td dir="ltr" style="text-align:right;font-weight:bold;color:#0D0F13;">{{ $order->customer_phone }}</td>
                    </tr>
                    @if($order->customer_email)
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">البريد الإلكتروني:</td>
                        <td dir="ltr" style="text-align:right;">{{ $order->customer_email }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">المحافظة / المنطقة:</td>
                        <td>{{ $order->governorate }} — {{ $order->city }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">العنوان:</td>
                        <td>{{ $order->address }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">طريقة الدفع:</td>
                        <td style="font-weight:bold;color:#1C61E7;">{{ strtoupper((string) $order->payment_method) }}</td>
                    </tr>
                    @if($order->payment_reference)
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">مرجع التحويل:</td>
                        <td dir="ltr" style="text-align:right;">{{ $order->payment_reference }}</td>
                    </tr>
                    @endif
                    @if($order->payment_proof_image)
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">إيصال التحويل:</td>
                        <td>
                            @php
                                $proofUrl = str_starts_with($order->payment_proof_image, 'http')
                                    ? $order->payment_proof_image
                                    : ($appUrl ? $appUrl.$order->payment_proof_image : $order->payment_proof_image);
                            @endphp
                            <a href="{{ $proofUrl }}" style="color:#FE831C;font-weight:bold;">عرض صورة الإيصال ↗</a>
                        </td>
                    </tr>
                    @endif
                    @if($order->notes)
                    <tr>
                        <td style="font-weight:bold;color:#64748B;">ملاحظات العميل:</td>
                        <td>{{ $order->notes }}</td>
                    </tr>
                    @endif
                </table>

                <h2 style="margin:24px 0 12px;font-size:15px;color:#0D0F13;border-bottom:1px solid #E2E8F0;padding-bottom:8px;">المنتجات المطلوبة</h2>
                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:#F8FAFC;border-bottom:2px solid #E2E8F0;color:#475569;">
                            <th align="right">المنتج</th>
                            <th align="center">الكمية</th>
                            <th align="left">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        <tr style="border-bottom:1px solid #F1F5F9;">
                            <td>
                                <div style="font-weight:bold;color:#0D0F13;">{{ $item->product_name }}</div>
                                @if(is_array($item->selected_options) && count($item->selected_options) > 0)
                                    <div style="font-size:11px;color:#64748B;margin-top:2px;">
                                        @foreach($item->selected_options as $opt)
                                            <span>{{ $opt['name_ar'] ?? $opt['name'] ?? '' }}: {{ $opt['value_ar'] ?? $opt['value'] ?? '' }}</span>@if(!$loop->last) | @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td align="center" style="font-weight:bold;">{{ $item->quantity }}</td>
                            <td align="left" style="font-weight:bold;white-space:nowrap;">{{ number_format((float) $item->line_total, 0) }} EGP</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <table width="100%" cellpadding="6" cellspacing="0" style="margin-top:16px;background:#F8FAFC;border-radius:12px;padding:12px;font-size:13px;">
                    <tr>
                        <td style="color:#64748B;">المجموع الفرعي:</td>
                        <td align="left" style="font-weight:bold;">{{ number_format((float) $order->subtotal, 0) }} EGP</td>
                    </tr>
                    @if($order->discount_amount > 0)
                    <tr>
                        <td style="color:#059669;font-weight:bold;">الخصم ({{ $order->coupon_code }}):</td>
                        <td align="left" style="color:#059669;font-weight:bold;">-{{ number_format((float) $order->discount_amount, 0) }} EGP</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="color:#64748B;">الشحن ({{ $order->governorate }}):</td>
                        <td align="left" style="font-weight:bold;">
                            {{ $order->shipping_fee > 0 ? number_format((float) $order->shipping_fee, 0).' EGP' : 'مجاني' }}
                        </td>
                    </tr>
                    @if($order->free_shaker_included)
                    <tr>
                        <td colspan="2" style="color:#059669;font-weight:bold;font-size:12px;">🎁 يشمل شيكر برو مجاني هدية</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="font-size:16px;font-weight:800;color:#0D0F13;border-top:1px solid #E2E8F0;padding-top:10px;">الإجمالي المستحق:</td>
                        <td align="left" style="font-size:18px;font-weight:800;color:#FE831C;border-top:1px solid #E2E8F0;padding-top:10px;">{{ number_format((float) $order->total, 0) }} EGP</td>
                    </tr>
                </table>

                @if($appUrl)
                <div style="margin-top:24px;text-align:center;">
                    <a href="{{ $appUrl }}/admin" style="display:inline-block;background:#FE831C;color:#0D0F13;text-decoration:none;font-weight:800;font-size:14px;padding:12px 28px;border-radius:10px;">
                        فتح لوحة التحكم ومتابعة الطلب
                    </a>
                </div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
