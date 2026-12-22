<?php

namespace App\Support;

final class AdminPermissions
{
    /**
     * Full permission matrix grouped by module for UI rendering and validation.
     *
     * @return array<int, array{
     *     group: string,
     *     label_en: string,
     *     label_ar: string,
     *     permissions: array<int, array{key: string, label_en: string, label_ar: string, desc_en: string, desc_ar: string}>
     * }>
     */
    public static function catalog(): array
    {
        return [
            [
                'group' => 'dashboard',
                'label_en' => 'Dashboard & Analytics',
                'label_ar' => 'لوحة الإحصائيات والتقارير',
                'permissions' => [
                    [
                        'key' => 'dashboard.view',
                        'label_en' => 'View Analytics & KPIs',
                        'label_ar' => 'عرض الإحصائيات ومؤشرات الأداء',
                        'desc_en' => 'Access revenue charts, KPIs, top products, and governorate insights.',
                        'desc_ar' => 'الوصول لمخططات المبيعات والمؤشرات وأكثر المنتجات والمحافظات طلباً.',
                    ],
                ],
            ],
            [
                'group' => 'orders',
                'label_en' => 'Orders & Fulfillment',
                'label_ar' => 'الطلبات والشحن',
                'permissions' => [
                    [
                        'key' => 'orders.view',
                        'label_en' => 'View Orders',
                        'label_ar' => 'عرض الطلبات',
                        'desc_en' => 'Browse orders, customer shipping addresses, and order items.',
                        'desc_ar' => 'استعراض الطلبات وعناوين الشحن وتفاصيل المنتجات المطلوبة.',
                    ],
                    [
                        'key' => 'orders.update_status',
                        'label_en' => 'Update Order Status & Tracking',
                        'label_ar' => 'تحديث حالة الطلب ورقم التتبع',
                        'desc_en' => 'Change order statuses (pending, confirmed, shipped, delivered, cancelled).',
                        'desc_ar' => 'تعديل حالة الطلب وإضافة رقم بوليصة الشحن.',
                    ],
                    [
                        'key' => 'orders.manage',
                        'label_en' => 'Manage Order Notes & Delete Orders',
                        'label_ar' => 'إدارة ملاحظات الطلبات وحذفها',
                        'desc_en' => 'Edit internal admin notes, export CSV, and delete test/cancelled orders.',
                        'desc_ar' => 'تعديل الملاحظات الداخلية وتصدير الطلبات وحذف الطلبات الملغاة.',
                    ],
                ],
            ],
            [
                'group' => 'products',
                'label_en' => 'Products & Inventory',
                'label_ar' => 'المنتجات والمخزون',
                'permissions' => [
                    [
                        'key' => 'products.view',
                        'label_en' => 'View Products',
                        'label_ar' => 'عرض المنتجات',
                        'desc_en' => 'Browse catalog items, prices, and inventory stock counts.',
                        'desc_ar' => 'عرض قائمة المنتجات والأسعار وحالة المخزون.',
                    ],
                    [
                        'key' => 'products.create',
                        'label_en' => 'Create Products & Upload Images',
                        'label_ar' => 'إضافة منتجات ورفع/لصق الصور',
                        'desc_en' => 'Add new supplements and upload or paste product photos.',
                        'desc_ar' => 'إضافة منتجات جديدة ورفع الصور أو لصقها من الحافظة.',
                    ],
                    [
                        'key' => 'products.edit',
                        'label_en' => 'Edit Products, Prices & Stock',
                        'label_ar' => 'تعديل المنتجات والأسعار والمخزون',
                        'desc_en' => 'Modify product info, pricing, discounts, gallery images, and stock.',
                        'desc_ar' => 'تعديل بيانات المنتج والأسعار والصور والمخزون وحالة التفعيل.',
                    ],
                    [
                        'key' => 'products.delete',
                        'label_en' => 'Delete Products',
                        'label_ar' => 'حذف المنتجات',
                        'desc_en' => 'Permanently remove products from the catalog.',
                        'desc_ar' => 'حذف المنتجات نهائياً من قاعدة البيانات.',
                    ],
                ],
            ],
            [
                'group' => 'categories',
                'label_en' => 'Categories',
                'label_ar' => 'التصنيفات',
                'permissions' => [
                    [
                        'key' => 'categories.view',
                        'label_en' => 'View Categories',
                        'label_ar' => 'عرض التصنيفات',
                        'desc_en' => 'View store categories and sort order.',
                        'desc_ar' => 'استعراض تصنيفات المتجر وترتيبها.',
                    ],
                    [
                        'key' => 'categories.manage',
                        'label_en' => 'Manage Categories',
                        'label_ar' => 'إدارة التصنيفات',
                        'desc_en' => 'Create, edit, upload images, reorder, and delete categories.',
                        'desc_ar' => 'إضافة وتعديل وحذف التصنيفات ورفع صورها وترتيبها.',
                    ],
                ],
            ],
            [
                'group' => 'customers',
                'label_en' => 'Customers CRM',
                'label_ar' => 'بيانات العملاء (CRM)',
                'permissions' => [
                    [
                        'key' => 'customers.view',
                        'label_en' => 'View Customers & Order History',
                        'label_ar' => 'عرض العملاء وسجل طلباتهم',
                        'desc_en' => 'Access customer directory, phone numbers, addresses, and spend history.',
                        'desc_ar' => 'استعراض قاعدة بيانات العملاء وأرقام الهواتف والعناوين وسجل الشراء.',
                    ],
                    [
                        'key' => 'customers.manage',
                        'label_en' => 'Manage Customer Profiles & Notes',
                        'label_ar' => 'تعديل بيانات العملاء والملاحظات',
                        'desc_en' => 'Create customers, edit profiles, add VIP tags and CRM notes.',
                        'desc_ar' => 'إضافة عملاء وتعديل بياناتهم وإضافة وسوم VIP وملاحظات المتابعة.',
                    ],
                    [
                        'key' => 'customers.import_export',
                        'label_en' => 'Import & Export Customer Data',
                        'label_ar' => 'استيراد وتصدير بيانات العملاء',
                        'desc_en' => 'Sync customers from orders, import WordPress JSON/CSV, and export CSV.',
                        'desc_ar' => 'مزامنة العملاء من الطلبات واستيراد ملفات ووردبريس/CSV وتصدير البيانات.',
                    ],
                ],
            ],
            [
                'group' => 'marketing',
                'label_en' => 'Marketing (Coupons & VIP Club)',
                'label_ar' => 'التسويق (الكوبونات ونادي VIP)',
                'permissions' => [
                    [
                        'key' => 'coupons.view',
                        'label_en' => 'View Promo Codes',
                        'label_ar' => 'عرض أكواد الخصم',
                        'desc_en' => 'View active and paused coupon campaigns.',
                        'desc_ar' => 'عرض أكواد الخصم النشطة والمتوقفة.',
                    ],
                    [
                        'key' => 'coupons.manage',
                        'label_en' => 'Manage Promo Codes',
                        'label_ar' => 'إدارة أكواد الخصم',
                        'desc_en' => 'Create, edit, pause/activate, and delete discount codes.',
                        'desc_ar' => 'إنشاء وتعديل وتفعيل وإيقاف وحذف أكواد الخصم.',
                    ],
                    [
                        'key' => 'subscribers.view',
                        'label_en' => 'View VIP Subscribers',
                        'label_ar' => 'عرض مشتركي نادي VIP',
                        'desc_en' => 'View newsletter & VIP club leads.',
                        'desc_ar' => 'استعراض قائمة مشتركي العروض والنشرة البريدية.',
                    ],
                    [
                        'key' => 'subscribers.manage',
                        'label_en' => 'Export & Remove Subscribers',
                        'label_ar' => 'تصدير وحذف المشتركين',
                        'desc_en' => 'Export subscriber lists to CSV or delete contacts.',
                        'desc_ar' => 'تصدير قائمة المشتركين بصيغة CSV أو حذف جهات الاتصال.',
                    ],
                ],
            ],
            [
                'group' => 'reviews',
                'label_en' => 'Product Reviews',
                'label_ar' => 'تقييمات المنتجات',
                'permissions' => [
                    [
                        'key' => 'reviews.view',
                        'label_en' => 'View Product Reviews',
                        'label_ar' => 'عرض التقييمات',
                        'desc_en' => 'View customer ratings and product reviews.',
                        'desc_ar' => 'استعراض تقييمات ومراجعات العملاء للمنتجات.',
                    ],
                    [
                        'key' => 'reviews.manage',
                        'label_en' => 'Moderate Reviews',
                        'label_ar' => 'إدارة واعتماد التقييمات',
                        'desc_en' => 'Approve, hide, mark verified, or delete customer reviews.',
                        'desc_ar' => 'اعتماد أو إخفاء أو توثيق أو حذف تقييمات العملاء.',
                    ],
                ],
            ],
            [
                'group' => 'settings',
                'label_en' => 'Store Settings',
                'label_ar' => 'إعدادات المتجر',
                'permissions' => [
                    [
                        'key' => 'settings.view',
                        'label_en' => 'View Store Settings',
                        'label_ar' => 'عرض إعدادات المتجر',
                        'desc_en' => 'View store contact info, shipping fees, and thresholds.',
                        'desc_ar' => 'عرض إعدادات التواصل وأسعار الشحن والحد الأدنى للشحن المجاني.',
                    ],
                    [
                        'key' => 'settings.manage',
                        'label_en' => 'Update Store Settings',
                        'label_ar' => 'تعديل إعدادات المتجر',
                        'desc_en' => 'Change phone, WhatsApp, shipping fee, and free-shaker thresholds.',
                        'desc_ar' => 'تعديل رقم الواتساب والهاتف وسعر الشحن وحدود العروض.',
                    ],
                ],
            ],
            [
                'group' => 'security',
                'label_en' => 'Team, Roles & Security',
                'label_ar' => 'الفريق والصلاحيات والأمان',
                'permissions' => [
                    [
                        'key' => 'admins.view',
                        'label_en' => 'View Team Members',
                        'label_ar' => 'عرض أعضاء الإدارة',
                        'desc_en' => 'View admin/staff accounts and last login activity.',
                        'desc_ar' => 'استعراض حسابات المشرفين والموظفين وآخر تسجيل دخول.',
                    ],
                    [
                        'key' => 'admins.manage',
                        'label_en' => 'Manage Team Members',
                        'label_ar' => 'إدارة حسابات الفريق',
                        'desc_en' => 'Create, edit, suspend, reset password, or remove staff accounts.',
                        'desc_ar' => 'إضافة وتعديل وتعطيل وتغيير كلمة مرور أو حذف حسابات الفريق.',
                    ],
                    [
                        'key' => 'roles.view',
                        'label_en' => 'View Roles & Permissions',
                        'label_ar' => 'عرض الأدوار والصلاحيات',
                        'desc_en' => 'Inspect all roles and their assigned permissions.',
                        'desc_ar' => 'استعراض جميع الأدوار الوظيفية وصلاحياتها التفصيلية.',
                    ],
                    [
                        'key' => 'roles.manage',
                        'label_en' => 'Manage Roles & Permissions',
                        'label_ar' => 'إدارة الأدوار والصلاحيات',
                        'desc_en' => 'Create custom roles and customize granular permission checkboxes.',
                        'desc_ar' => 'إنشاء وتعديل وحذف الأدوار وتخصيص كل صلاحية بدقة.',
                    ],
                    [
                        'key' => 'activity.view',
                        'label_en' => 'View Audit & Activity Logs',
                        'label_ar' => 'عرض سجل النشاطات (Audit Log)',
                        'desc_en' => 'Monitor every action performed by staff across the admin portal.',
                        'desc_ar' => 'مراقبة كافة العمليات والتعديلات التي قام بها أعضاء الفريق بالتاريخ والـ IP.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Flat list of all valid granular permission keys.
     *
     * @return list<string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::catalog() as $group) {
            foreach ($group['permissions'] as $perm) {
                $keys[] = $perm['key'];
            }
        }

        return $keys;
    }

    /**
     * Default system roles & their permissions.
     *
     * @return array<int, array{name: string, slug: string, description: string, permissions: list<string>, is_system: bool}>
     */
    public static function defaultRoles(): array
    {
        return [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Unrestricted full control over store operations, team accounts, roles, and settings.',
                'permissions' => ['*'],
                'is_system' => true,
            ],
            [
                'name' => 'Store Manager',
                'slug' => 'store-manager',
                'description' => 'Full daily operations: orders, products, categories, customers, marketing, and reviews.',
                'permissions' => [
                    'dashboard.view',
                    'orders.view',
                    'orders.update_status',
                    'orders.manage',
                    'products.view',
                    'products.create',
                    'products.edit',
                    'products.delete',
                    'categories.view',
                    'categories.manage',
                    'customers.view',
                    'customers.manage',
                    'customers.import_export',
                    'coupons.view',
                    'coupons.manage',
                    'subscribers.view',
                    'subscribers.manage',
                    'reviews.view',
                    'reviews.manage',
                    'settings.view',
                    'activity.view',
                ],
                'is_system' => false,
            ],
            [
                'name' => 'Orders & Fulfillment',
                'slug' => 'orders-operator',
                'description' => 'Confirm orders, update shipping status & tracking numbers, and contact customers.',
                'permissions' => [
                    'dashboard.view',
                    'orders.view',
                    'orders.update_status',
                    'orders.manage',
                    'customers.view',
                    'products.view',
                ],
                'is_system' => false,
            ],
            [
                'name' => 'Catalog & Content Editor',
                'slug' => 'catalog-editor',
                'description' => 'Add and edit products, upload/paste photos, manage inventory, categories, and reviews.',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'products.create',
                    'products.edit',
                    'categories.view',
                    'categories.manage',
                    'reviews.view',
                    'reviews.manage',
                ],
                'is_system' => false,
            ],
            [
                'name' => 'Customer Support & CRM',
                'slug' => 'support-agent',
                'description' => 'Handle customer inquiries, update CRM notes/tags, track orders, and manage VIP club.',
                'permissions' => [
                    'dashboard.view',
                    'orders.view',
                    'orders.update_status',
                    'customers.view',
                    'customers.manage',
                    'subscribers.view',
                    'reviews.view',
                ],
                'is_system' => false,
            ],
        ];
    }
}
