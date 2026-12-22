# دليل النشر التلقائي (CI/CD) على Hostinger عبر GitHub Actions

يقوم الـ Workflow في [deploy.yml](.github/workflows/deploy.yml) بـ:
1. عمل `composer install --no-dev --optimize-autoloader` على GitHub Actions (PHP 8.3).
2. عمل `npm ci && npm run build` لبناء ملفات Vite/Vue/Tailwind على GitHub Actions.
3. ضغط المشروع جاهزاً بالكامل للبرودكشن (`release.tar.gz`) بدون ملفات التطوير (`node_modules`, `.git`, `tests`, `.env`).
4. بناء مسار Hostinger تلقائياً من اليوزر والدومين:
   `/home/<SSH_USER>/domains/<DOMAIN>/public_html`
5. الرفع عبر SSH باستخدام الباسورد (`sshpass`) بدون الحاجة لـ Private Key.
6. **في أول Deploy فقط** (عند عدم وجود `.env`):
   - يولّد **اسم قاعدة بيانات MySQL + يوزر + باسورد قوي عشوائي (28 حرفاً)** صعب التخمين تلقائياً.
   - ينشئ قاعدة البيانات والمستخدم في MySQL ويعطيه الصلاحيات تلقائياً.
   - ينشئ ملف `.env` كامل بإعدادات البرودكشن و `APP_URL=https://<DOMAIN>` و `chmod 600`.
   - يولّد `APP_KEY` تلقائياً ويزيل ملف `default.php` الافتراضي من Hostinger وينشئ `.htaccess` لتحويل الطلبات إلى `public/`.
   - يشغّل `php artisan migrate --force` و `php artisan db:seed --force` و `php artisan storage:link`.
7. **في كل Deploy لاحق**:
   - يفعّل وضع الصيانة مؤقتاً، يحدّث الكود و `vendor/` و `public/build/` بدون المساس بـ `.env` أو `storage/`، يشغّل `migrate --force` فقط، يعمل `php artisan optimize`، ثم يعيد الموقع للعمل.

---

## 1. الـ GitHub Secrets المطلوبة (4 فقط!)

من المستودع على GitHub افتح:
**Settings → Secrets and variables → Actions → Secrets** وأضف:

| Secret | الوصف | مثال |
|---|---|---|
| `SSH_HOST` | IP أو دومين السيرفر من Hostinger | `185.xxx.xxx.xxx` |
| `SSH_USER` | اسم مستخدم SSH من Hostinger | `u123456789` |
| `SSH_PASSWORD` | كلمة مرور SSH | `YourSshPassword` |
| `DOMAIN` | الدومين بدون `https://` | `example.com` |

---

## 2. Secrets اختيارية (أضفها فقط لو احتجتها)

| Secret | الوصف | الافتراضي |
|---|---|---|
| `SSH_PORT` | بورت SSH (`65002` في Hostinger Shared، و `22` في VPS) | `65002` |
| `APP_NAME` | اسم التطبيق | `Nutrition Shop` |
| `APP_URL` | رابط الموقع (يُبنى تلقائياً من `DOMAIN`) | `https://<DOMAIN>` |
| `SSH_DEPLOY_PATH` | لتغيير المسار عن مسار Hostinger الافتراضي | `/home/<SSH_USER>/domains/<DOMAIN>/public_html` |
| `SSH_PHP_BIN` | مسار PHP 8.3+ إذا لم يُكتشف تلقائياً | اكتشاف تلقائي |
| `DB_ROOT_USERNAME` | يوزر MySQL أدمن (فقط لو `mysql` على السيرفر يطلب باسورد لإنشاء القاعدة) | فارغ |
| `DB_ROOT_PASSWORD` | باسورد MySQL أدمن | فارغ |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | إعدادات البريد الإلكتروني | `log` / `noreply@<DOMAIN>` |

---

## 3. متغيرات اختيارية (GitHub Variables)

من **Settings → Secrets and variables → Actions → Variables**:

| Variable | الوصف | الافتراضي |
|---|---|---|
| `PHP_VERSION` | إصدار PHP أثناء البناء على GitHub | `8.3` |
| `SEED_ON_FIRST_DEPLOY` | تشغيل `db:seed` في أول ديبلوي (`true` / `false`) | `true` |
| `HOSTINGER_PUBLIC_HTML_REDIRECT` | إنشاء `.htaccess` في `public_html` لتحويل الطلبات إلى `public/` | `true` |
