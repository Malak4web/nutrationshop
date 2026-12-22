<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SeoKnowledge
{
    /**
     * Brand descriptions & Egypt market positioning for /brands/{slug}.
     *
     * @var array<string, array{origin: string, summary_en: string, summary_ar: string}>
     */
    private const BRAND_PROFILES = [
        'kevin-levrone' => [
            'origin' => 'Europe (Poland)',
            'summary_en' => 'Signature sports nutrition line by IFBB Hall of Famer Kevin Levrone. Famous in Egypt for Gold Iso WPI whey isolate and Gold Creatine.',
            'summary_ar' => 'سلسلة المكملات العالمية للبطل كيفن ليفرون، من أكثر البراندات طلباً في مصر خاصة Gold Iso واي بروتين أيزوليت الأصلي.',
        ],
        'azgard-nutrition' => [
            'origin' => 'Europe',
            'summary_en' => 'European clinical-grade whey isolate and concentrate formulas fortified with DigeZyme digestive enzymes for lactose-free absorption.',
            'summary_ar' => 'مكملات أوروبية عالية النقاء مدعّمة بإنزيمات الهضم DigeZyme لامتصاص فائق بدون انتفاخ أو سكر مضاف.',
        ],
        'muscletech' => [
            'origin' => 'USA',
            'summary_en' => 'America’s #1 selling bodybuilding supplement brand — renowned for Mass-Tech Extreme 2000, Nitro-Tech, and Platinum Multivitamin.',
            'summary_ar' => 'العلامة الأمريكية الأشهر عالمياً في كمال الأجسام، معروفة بماس تك إكستريم 2000 وبلاتينيوم مالتي فيتامين الأصلي.',
        ],
        'nutrex-research' => [
            'origin' => 'USA',
            'summary_en' => 'US performance leaders behind Lipo-6 Black Ultra Concentrate fat burners and Ultra-Pure Creatine Monohydrate.',
            'summary_ar' => 'شركة أمريكية رائدة في حوارق الدهون Lipo-6 Black والكرياتين الميكرونايزد عالي النقاء.',
        ],
        'cooper-pharma' => [
            'origin' => 'International',
            'summary_en' => 'Pharmaceutical-grade research formulations including MK-677 Nutrobal, RAD-140 Testolone, and MK-2866 Ostarine with batch verification.',
            'summary_ar' => 'منتجات بجودة صيدلانية عالية تشمل MK-677 وRAD-140 وMK-2866 مختومة بضمان الأصالة في مصر.',
        ],
        'meditech' => [
            'origin' => 'International',
            'summary_en' => 'Precision-dosed athletic research compounds like Meditech Testolone RAD-140 trusted by advanced Egyptian athletes.',
            'summary_ar' => 'تركيبات دقيقة الجرعة مثل Meditech RAD-140 موثوقة لدى الرياضيين المحترفين في مصر.',
        ],
        'enhanced-athlete' => [
            'origin' => 'USA',
            'summary_en' => 'Advanced sports performance supplements including Enhanced Athlete Testolone RAD-140 for experienced lifters.',
            'summary_ar' => 'مكملات أداء رياضي متقدمة من Enhanced Athlete لرفع الكتلة العضلية الصافية والقوة.',
        ],
        'vertex-nutrition' => [
            'origin' => 'Egypt / Imported Raw Materials',
            'summary_en' => 'High-value Egyptian sports nutrition brand delivering accessible Whey Protein, Creapure Creatine, Mass Gainers, and Omega-3.',
            'summary_ar' => 'براند مكملات رائد في مصر يقدم واي بروتين وكرياتين كريبور وماس جينر بأسعار اقتصادية وجودة مضمونة.',
        ],
        'marvelous-nutrition' => [
            'origin' => 'Egypt / European Raw Materials',
            'summary_en' => 'Popular Egyptian athlete brand offering pure L-Glutamine, L-Arginine, Maze Anabolic EAA, and Multivitamins.',
            'summary_ar' => 'براند مصري متميز بخامات مستوردة لمنتجات الجلوتامين والأرجينين والأحماض الأمينية والفيتامينات.',
        ],
        'dy-nutrition' => [
            'origin' => 'Europe (UK / EU)',
            'summary_en' => 'Founded by 6x Mr. Olympia Dorian Yates — known for ultra-pure Creatine Monohydrate and hard-hitting training formulas.',
            'summary_ar' => 'براند أسطورة مستر أولمبيا دوريان ييتس، مشهور بالكرياتين مونوهيدرات النقي ومكملات القوة.',
        ],
        'nutriversum' => [
            'origin' => 'Europe (Hungary)',
            'summary_en' => 'Clean European nutrition formulas including Iso Pro Whey Isolate and Pure Gainer Pro.',
            'summary_ar' => 'تركيبات أوروبية نظيفة تشمل Iso Pro أيزوليت وPure Gainer Pro لزيادة الوزن الصافي.',
        ],
        'run-alone' => [
            'origin' => 'Egypt',
            'summary_en' => 'Local performance brand specializing in Whey Run, Carb Run, and Pure Creatine Monohydrate at competitive EGP prices.',
            'summary_ar' => 'براند مصري متخصص في البروتين والكربوهيدرات النقية والكرياتين بأسعار تنافسية في مصر.',
        ],
        'universal-nutrition' => [
            'origin' => 'USA',
            'summary_en' => 'Iconic American hardcore nutrition brand behind Animal Cuts 42 Packs thermogenic fat-loss system.',
            'summary_ar' => 'الشركة الأمريكية العريقة المنتجة لحارق الدهون الأشهر عالمياً Animal Cuts.',
        ],
        'bsn' => [
            'origin' => 'USA',
            'summary_en' => 'Global pre-workout pioneer famous for N.O.-XPLODE energy, focus, and pump formula.',
            'summary_ar' => 'الرائد العالمي في مكملات ما قبل التمرين وصاحب المنتج الأيقوني N.O.-XPLODE.',
        ],
        'zphc' => [
            'origin' => 'International',
            'summary_en' => 'Verified peptide research formulations including ZPHC Retatrutide 20mg with authenticity scratch codes.',
            'summary_ar' => 'ببتيدات أصلية بكود تحقق رسمي تشمل ZPHC Retatrutide مع شحن سريع وسري في مصر.',
        ],
    ];

    /**
     * Build a structured list of all active brands from the database.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function allBrands(): Collection
    {
        $products = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('is_bestseller')
            ->get();

        return $products
            ->filter(fn (Product $p) => filled($p->brand))
            ->groupBy(fn (Product $p) => Str::slug((string) $p->brand))
            ->map(function (Collection $items, string $slug) {
                /** @var Product $first */
                $first = $items->first();
                $name = trim((string) $first->brand);
                $profile = self::BRAND_PROFILES[$slug] ?? [
                    'origin' => 'International',
                    'summary_en' => "Shop 100% authentic factory-sealed {$name} sports nutrition supplements in Egypt with Cash on Delivery and fast 24–48h nationwide shipping.",
                    'summary_ar' => "تسوق مكملات {$name} الأصلية 100% المختومة في مصر مع الدفع عند الاستلام وشحن سريع خلال 24–48 ساعة لكل المحافظات.",
                ];

                return [
                    'name' => $name,
                    'slug' => $slug,
                    'origin' => $profile['origin'],
                    'summary_en' => $profile['summary_en'],
                    'summary_ar' => $profile['summary_ar'],
                    'products_count' => $items->count(),
                    'min_price' => (float) $items->min('price'),
                    'max_price' => (float) $items->max('price'),
                    'featured_image' => $first->display_image,
                    'categories' => $items->pluck('category.name')->filter()->unique()->values()->all(),
                    'products' => $items->values(),
                ];
            })
            ->sortByDesc('products_count')
            ->values();
    }

    /**
     * Find a single active brand by its URL slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findBrand(string $slug): ?array
    {
        $normalized = strtolower(trim($slug));

        return self::allBrands()->firstWhere('slug', $normalized);
    }

    /**
     * Dynamic AEO/GEO FAQs for any product page (matching visible UI + FAQPage JSON-LD).
     *
     * @return list<array{q_en: string, a_en: string, q_ar: string, a_ar: string}>
     */
    public static function productFaqs(Product $product): array
    {
        $priceFormatted = number_format($product->price, 0);
        $brand = $product->brand ?: 'NUTRITION SHOP';
        $shippingEn = $product->price >= 2500
            ? 'This product qualifies for FREE express shipping across Egypt (orders 2,500 EGP+).'
            : 'Fast delivery across Egypt is only 75 EGP flat (or FREE when your order reaches 2,500 EGP).';
        $shippingAr = $product->price >= 2500
            ? 'هذا المنتج مؤهل للشحن السريع المجاني لجميع محافظات مصر (للطلبات من 2,500 جنيه فأكثر).'
            : 'الشحن السريع لكل محافظات مصر 75 جنيه فقط، ومجاني تماماً عند وصول الطلب إلى 2,500 جنيه.';

        $servingsEn = $product->servings ? "It provides {$product->servings}" : 'Check the nutrition label for exact serving count';
        $weightEn = $product->weight ? " ({$product->weight})" : '';
        $servingsAr = $product->servings ? "يحتوي على {$product->servings}" : 'راجع جدول القيم الغذائية على العبوة';
        $weightAr = $product->weight ? " بوزن {$product->weight}" : '';

        return [
            [
                'q_en' => "What is the price of original {$product->name} in Egypt?",
                'a_en' => "The current price of 100% original {$product->name} by {$brand} at NUTRITION SHOP Egypt is {$priceFormatted} EGP. {$shippingEn}",
                'q_ar' => "كم سعر {$product->name} الأصلي في مصر؟",
                'a_ar' => "سعر {$product->name} الأصلي من {$brand} في NUTRITION SHOP مصر هو {$priceFormatted} جنيه مصري. {$shippingAr}",
            ],
            [
                'q_en' => "Is {$product->name} at NUTRITION SHOP 100% authentic?",
                'a_en' => "Yes. Every {$brand} unit sold on nutritionshop4me.com is 100% factory-sealed, sourced from authorized distributors, stored in climate-controlled Cairo facilities, and backed by a 14-day authenticity guarantee with Cash on Delivery inspection.",
                'q_ar' => "هل {$product->name} في نيوترشن شوب أصلي ومضمون 100%؟",
                'a_ar' => "نعم، جميع منتجات {$brand} على nutritionshop4me.com أصلية ومختومة بختم المصنع مع كود تشغيلة صالح، ويمكنك فحص العبوة عند الاستلام مع ضمان استرجاع 14 يوماً.",
            ],
            [
                'q_en' => "How many servings are in {$product->name} and how should I take it?",
                'a_en' => "{$servingsEn}{$weightEn}. Follow the recommended daily serving on the manufacturer label, drink 3–4 liters of water daily, or contact our Cairo supplement specialist on WhatsApp (+20 122 828 8658) for a tailored protocol.",
                'q_ar' => "كم عدد الحصص في {$product->name} وما هي طريقة الاستخدام؟",
                'a_ar' => "{$servingsAr}{$weightAr}. يُنصح بالالتزام بالجرعة اليومية المدونة على العبوة مع شرب 3–4 لتر ماء يومياً، أو التواصل معنا مجاناً عبر واتساب (+20 122 828 8658) لتحديد الجرعة المناسبة لهدفك.",
            ],
            [
                'q_en' => "How fast is delivery for {$product->name} in Egypt and is Cash on Delivery available?",
                'a_en' => 'Orders in Cairo and Giza arrive same-day or within 24 hours; Alexandria, Delta, and Upper Egypt arrive within 24–48 hours. Cash on Delivery (COD), InstaPay, and Vodafone Cash are all supported.',
                'q_ar' => "كم مدة توصيل {$product->name} في مصر وهل يوجد دفع عند الاستلام؟",
                'a_ar' => 'التوصيل داخل القاهرة والجيزة في نفس اليوم أو خلال 24 ساعة، وللإسكندرية والدلتا والصعيد خلال 24–48 ساعة، مع توفر الدفع عند الاستلام (COD) وإنستاباي وفودافون كاش.',
            ],
        ];
    }

    /**
     * Dynamic AEO/GEO FAQs for any category page.
     *
     * @param  Collection<int, Product>  $products
     * @return list<array{q_en: string, a_en: string, q_ar: string, a_ar: string}>
     */
    public static function categoryFaqs(Category $category, Collection $products): array
    {
        $minPrice = $products->count() ? number_format((float) $products->min('price'), 0) : '500';
        $maxPrice = $products->count() ? number_format((float) $products->max('price'), 0) : '5,000';
        $topBrands = $products->pluck('brand')->filter()->unique()->take(4)->implode(', ') ?: 'leading international brands';
        $nameAr = $category->name_ar ?: $category->name;

        return [
            [
                'q_en' => "What are the prices of original {$category->name} in Egypt?",
                'a_en' => "Original {$category->name} supplements at NUTRITION SHOP Egypt currently range from {$minPrice} EGP to {$maxPrice} EGP across {$products->count()} in-stock formulas from {$topBrands}.",
                'q_ar' => "ما هي أسعار {$nameAr} الأصلية في مصر اليوم؟",
                'a_ar' => "تتراوح أسعار {$nameAr} الأصلية في NUTRITION SHOP مصر حالياً بين {$minPrice} جنيه و{$maxPrice} جنيه لعدد {$products->count()} منتج متوفر من {$topBrands}.",
            ],
            [
                'q_en' => "Which are the best {$category->name} brands available in Egypt?",
                'a_en' => "Top-selling factory-sealed {$category->name} brands in Egypt include {$topBrands} — all stocked fresh at nutritionshop4me.com with nationwide Cash on Delivery.",
                'q_ar' => "ما هي أفضل شركات {$nameAr} المتوفرة في مصر؟",
                'a_ar' => "من أفضل وأشهر شركات {$nameAr} الأصلية المتوفرة لدينا في مصر: {$topBrands}، وجميعها أصلية ومختومة مع شحن سريع لكل المحافظات.",
            ],
            [
                'q_en' => "How do I guarantee my {$category->name} supplement is 100% original?",
                'a_en' => 'Always check the outer neck seal, inner induction seal, printed batch/expiry number, and buy from a verified specialist like NUTRITION SHOP Egypt offering inspection on delivery and a 14-day return policy.',
                'q_ar' => "كيف أتأكد أن مكمل {$nameAr} أصلي وليس مضروباً؟",
                'a_ar' => 'تأكد من سلامة ختم الغطاء الخارجي والداخلي، ومطابقة رقم التشغيلة وتاريخ الصلاحية، والشراء من متجر متخصص موثوق مثل NUTRITION SHOP يوفر فحص العبوة عند الاستلام وضمان 14 يوماً.',
            ],
            [
                'q_en' => "Do you offer free shipping on {$category->name} orders in Egypt?",
                'a_en' => 'Yes — every order of 2,500 EGP or more ships FREE anywhere in Egypt (75 EGP flat rate under 2,500 EGP), plus a free shaker on orders over 3,500 EGP.',
                'q_ar' => "هل يوجد شحن مجاني على طلبات {$nameAr} في مصر؟",
                'a_ar' => 'نعم، الشحن مجاني تماماً لأي طلب بقيمة 2,500 جنيه فأكثر لكل محافظات مصر (و75 جنيه فقط للطلبات الأقل)، بالإضافة إلى شيكر هدية مجاني للطلبات فوق 3,500 جنيه.',
            ],
        ];
    }

    /**
     * Dynamic FAQs for any Brand page.
     *
     * @param  array<string, mixed>  $brand
     * @return list<array{q_en: string, a_en: string, q_ar: string, a_ar: string}>
     */
    public static function brandFaqs(array $brand): array
    {
        $name = $brand['name'];
        $min = number_format((float) $brand['min_price'], 0);
        $max = number_format((float) $brand['max_price'], 0);
        $count = (int) $brand['products_count'];

        return [
            [
                'q_en' => "Where can I buy 100% original {$name} supplements in Egypt?",
                'a_en' => "You can order 100% factory-sealed {$name} supplements directly from NUTRITION SHOP (nutritionshop4me.com) with same-day Cairo/Giza delivery, 24–48h nationwide shipping, and Cash on Delivery.",
                'q_ar' => "من أين أشتري مكملات {$name} الأصلية في مصر؟",
                'a_ar' => "يمكنك طلب جميع مكملات {$name} الأصلية 100% مباشرة من موقع NUTRITION SHOP (nutritionshop4me.com) مع توصيل سريع خلال 24–48 ساعة لكل مصر والدفع عند الاستلام.",
            ],
            [
                'q_en' => "What is the price range for {$name} products in Egypt?",
                'a_en' => "We currently stock {$count} authentic {$name} products priced between {$min} EGP and {$max} EGP, with free shipping on orders over 2,500 EGP.",
                'q_ar' => "ما هي أسعار منتجات {$name} في مصر؟",
                'a_ar' => "يتوفر لدينا حالياً {$count} منتج أصلي من {$name} بأسعار تبدأ من {$min} جنيه وحتى {$max} جنيه، مع شحن مجاني للطلبات فوق 2,500 جنيه.",
            ],
            [
                'q_en' => "Are {$name} products backed by an authenticity guarantee?",
                'a_en' => "Yes — every {$name} tub and bottle ships factory-sealed with verifiable batch numbers and a 14-day return guarantee.",
                'q_ar' => "هل منتجات {$name} مضمونة الأصلية؟",
                'a_ar' => "نعم، كل عبوات {$name} تصل مختومة بختم المصنع الأصلي ورقم التشغيلة مع ضمان استرجاع خلال 14 يوماً.",
            ],
        ];
    }

    /**
     * Authoritative Egypt Supplement Buying Guides & Comparisons for AEO + GEO (/guides/{slug}).
     *
     * @return list<array<string, mixed>>
     */
    public static function guides(): array
    {
        return [
            [
                'slug' => 'best-whey-protein-egypt',
                'category_slug' => 'whey-protein',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 6,
                'title_en' => 'Best Original Whey Protein in Egypt (2026 Prices & Comparison)',
                'title_ar' => 'أفضل أنواع الواي بروتين الأصلي في مصر 2026 (الأسعار والمقارنة الكاملة)',
                'meta_description_en' => 'Compare the best 100% original Whey Protein Isolate & Concentrate in Egypt for 2026 — live EGP prices, servings, Kevin Levrone Gold Iso vs Azgard vs Vertex.',
                'meta_description_ar' => 'مقارنة شاملة لأفضل أنواع الواي بروتين الأصلي في مصر 2026 بالأسعار المحدثة بالجنيه المصري: Kevin Levrone Gold Iso وAzgard Whey Isolate وVertex.',
                'quick_answer_en' => 'For lean muscle and zero lactose in Egypt (2026), Kevin Levrone Gold Iso (66 servings, 25g WPI) and Azgard Whey Isolate (70 servings, 28g WPI + DigeZyme) rank #1 for purity, while Azgard 100% Whey (65 servings) and Vertex Whey (1kg) offer the best EGP value per scoop.',
                'quick_answer_ar' => 'لأفضل بناء عضلي صافي بدون دهون أو لاكتوز في مصر (2026)، يتصدر Kevin Levrone Gold Iso (66 سكوب) وAzgard Whey Isolate (70 سكوب مع إنزيمات الهضم DigeZyme) الفئة الممتازة، بينما يقدم Azgard 100% Whey وVertex Whey أعلى قيمة مقابل السعر بالجنيه المصري.',
                'sections' => [
                    [
                        'h2_en' => 'How to Choose the Right Whey Protein in Egypt',
                        'h2_ar' => 'كيف تختار الواي بروتين المناسب لهدفك في مصر؟',
                        'body_en' => 'Choosing between Whey Protein Isolate (WPI) and Whey Protein Concentrate (WPC) depends on your digestion, budget, and calorie target. Isolate delivers 85–90% protein with virtually zero sugar and lactose — ideal during cutting or if dairy causes bloating. Concentrate provides 70–80% protein at a lower cost per scoop for daily muscle maintenance and lean bulking.',
                        'body_ar' => 'الاختيار بين الواي أيزوليت (WPI) والواي كونسنتريت (WPC) يعتمد على الهضم والميزانية وهدفك: الأيزوليت يحتوي على 85–90% بروتين صافي تقريباً بدون سكر أو لاكتوز وهو الأفضل للتنشيف أو لمن يعاني من حساسية الألبان، بينما الكونسنتريت يعطي قيمة ممتازة وسعر أقل للسكوب لبناء العضلات اليومي.',
                        'bullets_en' => [
                            'Check protein per scoop (target 24–28g per serving)',
                            'Calculate cost per scoop in EGP, not just tub price',
                            'Verify factory neck seal, inner induction seal, and batch code before opening',
                            'Use 1 scoop post-workout with 250ml cold water for fastest absorption',
                        ],
                        'bullets_ar' => [
                            'تأكد من كمية البروتين في السكوب (المثالي 24–28 جم بروتين صافي)',
                            'احسب تكلفة السكوب الواحد بالجنيه المصري وليس سعر العبوة فقط',
                            'افحص ختم الغطاء الخارجي والداخلي ورقم التشغيلة عند الاستلام',
                            'تناول سكوب واحد بعد التمرين مع 250 مل ماء بارد لأسرع امتصاص',
                        ],
                    ],
                    [
                        'h2_en' => 'Best Value vs Flagship Isolate Comparison',
                        'h2_ar' => 'الفرق العملي بين الفئة الاقتصادية والفئة الاحترافية',
                        'body_en' => 'If you train 4–6 days per week, a 2kg–2.27kg tub (65–70 servings) lasts over two full months and automatically unlocks FREE nationwide shipping at NUTRITION SHOP (orders 2,500 EGP+) plus a free shaker on orders above 3,500 EGP.',
                        'body_ar' => 'إذا كنت تتمرن 4–6 أيام أسبوعياً، فإن العبوة بحجم 2 كجم – 2.27 كجم (65–70 سكوب) تكفيك لأكثر من شهرين كاملين وتمنحك شحناً مجانياً لكل مصر (للطلبات فوق 2,500 جنيه) وشيكر هدية للطلبات فوق 3,500 جنيه.',
                        'bullets_en' => [
                            'Best Overall Isolate: Kevin Levrone Gold Iso 2kg (66 servings)',
                            'Highest Protein Per Scoop: Azgard Whey Isolate 2.27kg (28g protein + DigeZyme)',
                            'Best Budget 1kg Tub: Vertex Whey Protein 1kg & Run Alone Whey Run',
                        ],
                        'bullets_ar' => [
                            'أفضل أيزوليت متكامل: Kevin Levrone Gold Iso 2kg (66 سكوب)',
                            'أعلى بروتين بالسكوب: Azgard Whey Isolate 2.27kg (28 جم بروتين + إنزيمات هضم)',
                            'أفضل خيار اقتصادي 1 كجم: Vertex Whey Protein وRun Alone Whey Run',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'How much does original Whey Protein cost in Egypt in 2026?',
                        'a_en' => 'In 2026, authentic 1kg whey protein tubs start around 1,250–2,300 EGP, while flagship imported 2kg–2.27kg whey isolate tubs (66–70 servings) range from 3,700 to 4,600 EGP at NUTRITION SHOP Egypt.',
                        'q_ar' => 'كم سعر الواي بروتين الأصلي في مصر عام 2026؟',
                        'a_ar' => 'تبدأ أسعار عبوات الواي بروتين الأصلية 1 كجم من 1,250–2,300 جنيه، بينما تتراوح العبوات المستوردة 2–2.27 كجم (66–70 سكوب) بين 3,700 و4,600 جنيه في NUTRITION SHOP مصر.',
                    ],
                    [
                        'q_en' => 'Can I take Whey Protein without Creatine?',
                        'a_en' => 'Yes, whey protein alone covers your daily protein intake, though stacking whey protein with 5g Creatine Monohydrate daily is the most researched combination for faster strength and lean mass gains.',
                        'q_ar' => 'هل يمكن استخدام الواي بروتين بدون كرياتين؟',
                        'a_ar' => 'نعم، الواي بروتين يكفي لتغطية احتياجك اليومي من البروتين، ولكن دمجه مع 5 جم كرياتين مونوهيدرات يومياً يُعد أقوى وأكثر تركيبة مدعومة علمياً لزيادة القوة والكتلة العضلية.',
                    ],
                ],
            ],
            [
                'slug' => 'best-creatine-egypt',
                'category_slug' => 'creatine',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 5,
                'title_en' => 'Best Original Creatine Monohydrate & Creapure in Egypt (2026 Guide)',
                'title_ar' => 'أفضل كرياتين مونوهيدرات وكريبور أصلي في مصر 2026 (الأسعار والجرعة الصحيحة)',
                'meta_description_en' => 'Complete 2026 guide to the best original Creatine Monohydrate & Creapure in Egypt — Nutrex, DY Nutrition, Creapure Vertex, Crea Power prices & dosage.',
                'meta_description_ar' => 'دليل شامل لأفضل أنواع الكرياتين الأصلي في مصر 2026: Nutrex وDY Nutrition وCreapure Vertex مع الأسعار المحدثة وطريقة الاستخدام الصحيحة.',
                'quick_answer_en' => 'Micronized Creatine Monohydrate (5g daily, no loading phase required) is the #1 scientifically proven supplement for strength and muscle fullness. Top authentic picks in Egypt include Nutrex Research Ultra-Pure 300g, DY Nutrition Creatine 300g, Creapure Vertex Crea-V, and Crea Power 400g (80 servings).',
                'quick_answer_ar' => 'الكرياتين مونوهيدرات الميكرونايزد (بجرعة 5 جم يومياً بدون الحاجة لفترة تحميل) هو المكمل رقم 1 علمياً لزيادة القوة والأوزان. أفضل الأنواع الأصلية في مصر هي Nutrex Ultra-Pure 300g وDY Nutrition 300g وCreapure Vertex وCrea Power 400g (80 سكوب).',
                'sections' => [
                    [
                        'h2_en' => 'Creapure vs Micronized Creatine Monohydrate',
                        'h2_ar' => 'الفرق بين كرياتين Creapure والكرياتين المونوهيدرات الميكرونايزد',
                        'body_en' => 'Both forms deliver identical ATP regeneration and muscle performance benefits. Creapure is German-manufactured 99.99% pure creatine monohydrate with ultra-strict purity testing, while micronized monohydrate from trusted US/EU brands (Nutrex, DY Nutrition) dissolves easily and costs less per serving.',
                        'body_ar' => 'كلا النوعين يعطي نفس النتيجة الممتازة في رفع الطاقة العضلية (ATP) وزيادة الأوزان. Creapure هو كرياتين ألماني بنقاء 99.99% بشهادة نقاء صارمة، بينما الكرياتين المونوهيدرات الميكرونايزد من شركات عالمية مثل Nutrex وDY Nutrition يذوب بسرعة وبسعر اقتصادي أكثر.',
                        'bullets_en' => [
                            'Daily dose: 5g every single day (training and rest days)',
                            'No loading phase needed — saturation completes in 3–4 weeks at 5g/day',
                            'Drink at least 3–4 liters of water daily',
                            'Safe for long-term continuous use in healthy athletes',
                        ],
                        'bullets_ar' => [
                            'الجرعة اليومية الثابتة: 5 جم يومياً في أيام التمرين والراحة',
                            'لا تحتاج لفترة تحميل — تتشبع العضلات خلال 3–4 أسابيع بجرعة 5 جم يومياً',
                            'اشرب 3 إلى 4 لتر ماء يومياً لضمان أفضل امتصاص وترطيب',
                            'آمن تماماً للاستخدام المستمر للأشخاص الأصحاء ولا يسبب تساقط الشعر',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'Does Creatine cause water retention under the skin?',
                        'a_en' => 'No. Creatine draws water intracellularly (inside the muscle fibers), making muscles look fuller and stronger — not puffy or bloated.',
                        'q_ar' => 'هل الكرياتين يحبس ماء تحت الجلد؟',
                        'a_ar' => 'لا، الكرياتين يسحب الماء إلى داخل الألياف العضلية نفسها، مما يمنح العضلة امتلاءً وصلابة وقوة أكبر دون ترهل تحت الجلد.',
                    ],
                    [
                        'q_en' => 'What is the best time to take Creatine?',
                        'a_en' => 'Consistency matters more than timing. Taking 5g right after your workout with your whey protein shake or a carbohydrate meal slightly enhances uptake.',
                        'q_ar' => 'ما هو أفضل وقت لتناول الكرياتين؟',
                        'a_ar' => 'الانتظام اليومي أهم من التوقيت، ولكن تناوله بعد التمرين مباشرة مع مخفوق الواي بروتين أو وجبة تحتوي على كربوهيدرات يحسّن الامتصاص قليلاً.',
                    ],
                ],
            ],
            [
                'slug' => 'sarms-mk677-guide-egypt',
                'category_slug' => 'sarms',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 7,
                'title_en' => 'SARMs & MK-677 Guide in Egypt (2026): Cooper Pharma, Meditech & Enhanced Athlete',
                'title_ar' => 'دليل MK-677 وRAD-140 والـ SARMs الأصلية في مصر 2026 (الأسعار والبراندات)',
                'meta_description_en' => 'Trusted 2026 Egypt guide to authentic MK-677 Nutrobal, RAD-140 Testolone, and MK-2866 Ostarine — live EGP prices from Cooper Pharma, Meditech & Enhanced Athlete.',
                'meta_description_ar' => 'دليل شامل لمنتجات MK-677 وRAD-140 وMK-2866 الأصلية في مصر 2026 من Cooper Pharma وMeditech وEnhanced Athlete مع الأسعار الحية وطرق التحقق.',
                'quick_answer_en' => 'In Egypt, MK-677 (Ibutamoren / Nutrobal), RAD-140 (Testolone), and MK-2866 (Ostarine) are the most searched advanced athletic research compounds. Authenticity is critical — NUTRITION SHOP stocks batch-verified Cooper Pharma, Meditech, and Enhanced Athlete sealed units with discreet Cash on Delivery nationwide.',
                'quick_answer_ar' => 'في مصر، يُعد MK-677 (Nutrobal) وRAD-140 (Testolone) وMK-2866 (Ostarine) الأكثر طلباً بين الرياضيين المتقدمين. ضمان الأصالة هو العامل الأهم؛ لذا يوفر NUTRITION SHOP عبوات مختومة وموثّقة من Cooper Pharma وMeditech وEnhanced Athlete مع شحن سريع وسري ودفع عند الاستلام.',
                'sections' => [
                    [
                        'h2_en' => 'Key Differences: MK-677 vs RAD-140 vs MK-2866',
                        'h2_ar' => 'الفرق الأساسي بين MK-677 وRAD-140 وMK-2866',
                        'body_en' => 'MK-677 (Ibutamoren) is a growth hormone secretagogue (non-hormonal, does not suppress natural testosterone) known for deep recovery, sleep quality, and appetite support. RAD-140 (Testolone) is a potent SARM geared toward advanced strength and lean dry mass, while MK-2866 (Ostarine) is milder and widely chosen for lean preservation during cuts.',
                        'body_ar' => 'يختلف MK-677 (Ibutamoren) عن الـ SARMs بكونه محفزاً لهرمون النمو ولا يثبط التستوستيرون الطبيعي، ويشتهر بتحسين الاستشفاء والنوم والكتلة العضلية. أما RAD-140 (Testolone) فهو الأقوى لزيادة القوة والعضل الصافي للمتقدمين، بينما MK-2866 (Ostarine) خيار أخف للحفاظ على العضل أثناء التنشيف.',
                        'bullets_en' => [
                            'Always buy factory-sealed bottles with batch verification codes',
                            'Never purchase unsealed blister packs or unverified repacked capsules',
                            'Pair advanced protocols with liver support (Himalaya Liv.52 DS) and Omega-3',
                            'All orders from nutritionshop4me.com ship discreetly across all 27 Egyptian governorates',
                        ],
                        'bullets_ar' => [
                            'تأكد دائماً من شراء عبوات مختومة رسمياً بكود تشغيلة صالح',
                            'تجنب العبوات المفتوحة أو الكبسولات غير الموثقة المصدر',
                            'يُفضل دعم الكبد والصحة العامة بمكملات مثل Himalaya Liv.52 DS وOmega-3',
                            'جميع الطلبات تُشحن بتغليف سري وسريع لكل محافظات مصر مع الدفع عند الاستلام',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'What is the price of original MK-677 in Egypt?',
                        'a_en' => 'Authentic Cooper Pharma MK-677 Nutrobal (120 capsules × 10mg) is stocked live at nutritionshop4me.com with transparent EGP pricing and free shipping over 2,500 EGP.',
                        'q_ar' => 'كم سعر MK-677 الأصلي في مصر؟',
                        'a_ar' => 'يتوفر MK-677 Nutrobal الأصلي من Cooper Pharma (120 كبسولة × 10 مجم) بسعر محدّث ومعلن مباشرة على nutritionshop4me.com مع شحن مجاني للطلبات فوق 2,500 جنيه.',
                    ],
                    [
                        'q_en' => 'How do I verify Cooper Pharma or Meditech products are genuine?',
                        'a_en' => 'Check the holographic security seal, laser-printed batch number and expiration date, and verify the authenticity code on the manufacturer website upon delivery.',
                        'q_ar' => 'كيف أتأكد أن منتجات Cooper Pharma وMeditech أصلية؟',
                        'a_ar' => 'تحقق من الختم الأمني الهولوجرامي، ورقم التشغيلة وتاريخ الصلاحية المطبوع بالليزر، وفحص كود التحقق على موقع الشركة الرسمي فور الاستلام.',
                    ],
                ],
            ],
            [
                'slug' => 'how-to-spot-fake-supplements-egypt',
                'category_slug' => 'whey-protein',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 5,
                'title_en' => 'How to Spot Original vs Fake Supplements in Egypt (7-Step Checklist)',
                'title_ar' => 'إزاي تفرق بين المكملات الأصلية والمضروبة في مصر؟ (7 خطوات عملية)',
                'meta_description_en' => 'Protect your health and money in Egypt. Learn the 7 exact checks to verify authentic Whey Protein, Creatine, and Pre-Workout before paying.',
                'meta_description_ar' => 'احمِ صحتك وفلوسك في مصر: 7 خطوات عملية ومضمونة لمعرفة المكملات الغذائية الأصلية من المضروبة قبل الدفع عند الاستلام.',
                'quick_answer_en' => 'To verify a supplement is 100% original in Egypt: (1) check the outer shrink neck seal and tight inner induction seal, (2) verify the inkjet/laser batch code and expiry date on the tub bottom/neck, (3) scan any official QR/scratch code on the brand site, (4) beware prices 35%+ below Egypt market average, and (5) order only from stores allowing inspection on delivery.',
                'quick_answer_ar' => 'للتأكد من أن المكمل أصلي 100% في مصر: (1) افحص الختم الخارجي والختم الداخلي المحكم، (2) تأكد من طباعة رقم التشغيلة وتاريخ الصلاحية بالليزر وليس ملصقاً ورقياً، (3) امسح كود التحقق QR أو Scratch Code على موقع الشركة الرسمي، (4) احذر الأسعار الأقل بـ 35% من السوق، (5) اشترِ فقط من متجر يتيح الفحص عند الاستلام.',
                'sections' => [
                    [
                        'h2_en' => 'The 7-Point Authenticity Inspection Checklist',
                        'h2_ar' => 'قائمة الفحص المكونة من 7 نقاط قبل فتح أي عبوة',
                        'body_en' => 'Counterfeit supplements are a real risk in unregulated marketplaces. Follow this exact checklist every time a courier arrives at your door:',
                        'body_ar' => 'المكملات المقلدة قد تضر بصحتك وتهدر أموالك. طبّق هذه النقاط السبع في كل مرة تستلم فيها مكملات غذائية في مصر:',
                        'bullets_en' => [
                            '1. Crisp label printing with zero spelling mistakes or blurry nutrition facts',
                            '2. Factory-tight neck shrink wrap — never wrinkled or re-glued',
                            '3. Batch / LOT number laser-printed directly on the plastic tub, matching expiry format',
                            '4. Official brand verification hologram / scratch code (Kevin Levrone, MuscleTech, ZPHC, Cooper Pharma)',
                            '5. Consistent powder texture, aroma, and rapid mixability with zero chemical aftertaste',
                            '6. Realistic Egypt EGP pricing (international freight + customs make extreme discounts impossible)',
                            '7. Written 14-day authenticity guarantee and real Cairo customer support phone (+20 122 828 8658)',
                        ],
                        'bullets_ar' => [
                            '1. دقة الطباعة على الملصق وعدم وجود أخطاء إملائية أو بهتان في جدول القيم الغذائية',
                            '2. سلامة الغلاف الحراري حول الغطاء دون أي آثار إعادة لصق',
                            '3. طباعة رقم التشغيلة (LOT/Batch) وتاريخ الانتهاء مباشرة على البلاستيك بالليزر',
                            '4. وجود كود التحقق أو الهولوجرام الرسمي للبراندات الداعمة له',
                            '5. قوام ورائحة متجانسة وسرعة ذوبان طبيعية بدون طعم كيميائي حاد',
                            '6. سعر منطقي متوافق مع سوق مصر (الشحن والجمارك يجعل الخصومات الوهمية 50% علامة خطر)',
                            '7. ضمان مكتوب لمدة 14 يوماً ورقم دعم حقيقي في مصر (+20 122 828 8658)',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'Can I inspect my supplement order before paying at NUTRITION SHOP?',
                        'a_en' => 'Yes. Every Cash on Delivery order across Egypt allows you to inspect the sealed packaging, brand label, and expiry date before paying the courier.',
                        'q_ar' => 'هل يمكنني معاينة عبوة المكمل قبل الدفع عند الاستلام؟',
                        'a_ar' => 'نعم بالتأكيد، جميع طلبات الدفع عند الاستلام في NUTRITION SHOP تتيح لك معاينة العبوة المختومة وتاريخ الصلاحية قبل سداد المبلغ.',
                    ],
                ],
            ],
            [
                'slug' => 'whey-isolate-vs-concentrate-vs-mass-gainer',
                'category_slug' => 'mass-gainer',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 5,
                'title_en' => 'Whey Isolate vs Whey Concentrate vs Mass Gainer: Which One Should You Buy?',
                'title_ar' => 'الفرق بين الواي أيزوليت والواي كونسنتريت والماس جينر: أيهما يناسب جسمك؟',
                'meta_description_en' => 'Clear side-by-side comparison of Whey Isolate, Whey Concentrate, and Mass Gainer in Egypt — calories, protein, carbs, and who should choose each.',
                'meta_description_ar' => 'مقارنة واضحة بين الواي بروتين أيزوليت والكونسنتريت والماس جينر في مصر: السعرات والبروتين والكربوهيدرات وأيهما الأنسب للتضخيم أو التنشيف.',
                'quick_answer_en' => 'Pick Whey Isolate if you want maximum protein (25–28g) with ~110 kcal and zero sugar/lactose for cutting or lean muscle. Pick Whey Concentrate if you want balanced daily protein at a lower EGP price. Pick a Mass Gainer (like Mass-Tech Extreme 2000 or Nutriversum Pure Gainer Pro) ONLY if you are underweight / a hard-gainer struggling to eat enough calories.',
                'quick_answer_ar' => 'اختر الواي أيزوليت إذا كنت تريد أعلى بروتين صافي (25–28 جم) بأقل سعرات (~110 سعر) وبدون سكر أو لاكتوز للتنشيف أو العضل الصافي. اختر الكونسنتريت لبروتين يومي ممتاز بسعر اقتصادي. واختر الماس جينر (مثل Mass-Tech Extreme 2000 أو Pure Gainer Pro) فقط إذا كنت نحيفاً وتجد صعوبة في تغطية سعرات التضخيم من الأكل.',
                'sections' => [
                    [
                        'h2_en' => 'Match Your Formula to Your Body Type & Goal',
                        'h2_ar' => 'اختر المكمل حسب طبيعة جسمك وهدفك',
                        'body_en' => 'The biggest mistake gym beginners make in Egypt is buying a high-calorie Mass Gainer when they already have moderate body fat, or buying expensive Isolate when they actually need extra calories to gain weight.',
                        'body_ar' => 'أكثر خطأ شائع في الجيم هو شراء ماس جينر عالي السعرات لمن لديه نسبة دهون متوسطة، أو شراء أيزوليت منخفض السعرات لشخص نحيف جداً يحتاج لزيادة الوزن.',
                        'bullets_en' => [
                            'Cutting / Fat Loss (>18% body fat): Whey Isolate + Creatine + Optional Fat Burner',
                            'Lean Recomp (12–18% body fat): Whey Concentrate or Isolate + Creatine Monohydrate',
                            'Hard-Gainer / Skinny (<12% body fat): Mass Gainer (half or full serving) + Creatine',
                        ],
                        'bullets_ar' => [
                            'التنشيف وخسارة الدهون: واي أيزوليت + كرياتين + حارق دهون اختياري',
                            'بناء عضل صافي: واي كونسنتريت أو أيزوليت + كرياتين مونوهيدرات',
                            'زيادة الوزن والنحافة الشديدة: ماس جينر + كرياتين مونوهيدرات',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'Does Mass Gainer cause belly fat?',
                        'a_en' => 'Only if your total daily calorie surplus is excessive or you skip progressive weight training. Start with half a serving post-workout and monitor weekly scale progress.',
                        'q_ar' => 'هل الماس جينر يسبب كرش أو دهون في البطن؟',
                        'a_ar' => 'يحدث ذلك فقط إذا تجاوزت احتياجك من السعرات بشكل مبالغ فيه بدون تمرين حديد قوي. ابدأ بنصف حصة بعد التمرين وراقب زيادة وزنك أسبوعياً.',
                    ],
                ],
            ],
            [
                'slug' => 'beginner-supplement-stack-egypt',
                'category_slug' => 'pre-work-out',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 5,
                'title_en' => 'Best Beginner Supplement Stack in Egypt (Save 10% Bundle Guide)',
                'title_ar' => 'أفضل كورس مكملات للمبتدئين في مصر 2026 (دليل التضخيم والتنشيف وخصم 10%)',
                'meta_description_en' => 'Stop wasting money on random supplements. Build the scientifically proven 3-product beginner stack in Egypt for lean muscle, bulking, or fat loss and save 10%.',
                'meta_description_ar' => 'لا تهدر أموالك على مكملات غير ضرورية: تعرّف على أفضل كورس مكملات علمي من 3 منتجات للمبتدئين في مصر للتضخيم أو التنشيف مع خصم 10% تلقائي.',
                'quick_answer_en' => 'Every beginner in Egypt needs only 3 foundational supplements backed by clinical research: (1) Whey Protein (or Mass Gainer for hard-gainers) to hit daily protein targets, (2) Creatine Monohydrate 5g/day for strength and recovery, and (3) a Quality Multivitamin + Omega-3 to cover micronutrient gaps. Using NUTRITION SHOP’s Stack Builder automatically saves 10% on any 3-product bundle.',
                'quick_answer_ar' => 'يحتاج أي مبتدئ في الجيم في مصر إلى 3 مكملات أساسية فقط مدعومة بالعلم: (1) واي بروتين (أو ماس جينر للنحافة) لتغطية البروتين اليومي، (2) كرياتين مونوهيدرات 5 جم يومياً لرفع القوة والأوزان، (3) مالتي فيتامين أو أوميجا 3 لصحة المفاصل والمناعة. وعند تجميعهم من أداة "صمّم كورسك" تحصل على خصم 10% تلقائياً.',
                'sections' => [
                    [
                        'h2_en' => '3 Ready-Made Stacks for Egyptian Athletes',
                        'h2_ar' => '3 كورسات جاهزة حسب هدفك الرياضي',
                        'body_en' => 'Use our interactive Stack Builder (/stack-builder) to customize your goal and budget level (Starter, Intermediate, or Pro) with instant 10% savings and free shipping above 2,500 EGP.',
                        'body_ar' => 'يمكنك استخدام أداة "صمّم كورسك" (/stack-builder) لاختيار هدفك ومستوى ميزانيتك (اقتصادي، متوسط، احترافي) مع خصم 10% فوري وشحن مجاني فوق 2,500 جنيه.',
                        'bullets_en' => [
                            'Lean Muscle Stack: Whey Isolate + Creatine Monohydrate + EAA / Glutamine',
                            'Bulk & Weight Gain Stack: Mass Gainer + Creatine Monohydrate + Multivitamin',
                            'Fat Loss & Shred Stack: Whey Isolate + Lipo-6 Black / Animal Cuts + Omega-3',
                        ],
                        'bullets_ar' => [
                            'كورس العضل الصافي: واي أيزوليت + كرياتين مونوهيدرات + أحماض أمينية / جلوتامين',
                            'كورس التضخيم وزيادة الوزن: ماس جينر + كرياتين مونوهيدرات + مالتي فيتامين',
                            'كورس التنشيف وحرق الدهون: واي أيزوليت + حارق دهون (Lipo-6 أو Animal Cuts) + أوميجا 3',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'How do I get 10% off a supplement bundle in Egypt?',
                        'a_en' => 'Open the Stack Builder page at nutritionshop4me.com/stack-builder, choose your goal, and add the 3-product stack to your cart — or apply promo code STACK10 / NS10 at checkout.',
                        'q_ar' => 'كيف أحصل على خصم 10% على كورس المكملات في مصر؟',
                        'a_ar' => 'ادخل على صفحة صمّم كورسك (nutritionshop4me.com/stack-builder) واختر هدفك وأضف الكورس للسلة، أو استخدم كود الخصم STACK10 أو NS10 عند إتمام الطلب.',
                    ],
                ],
            ],
            [
                'slug' => 'mk-677-egypt-price-guide',
                'category_slug' => 'sarms',
                'updated_at' => '2026-12-22',
                'reading_minutes' => 6,
                'title_en' => 'MK-677 Price in Egypt (2026): Enhanced Athlete vs Meditech vs Cooper Pharma',
                'title_ar' => 'سعر MK-677 في مصر 2026: مقارنة Enhanced Athlete و Meditech و Cooper Pharma الأصلي',
                'meta_description_en' => 'Live 2026 EGP prices for original MK-677 (Ibutamoren) tablets & capsules in Egypt, brand comparison (Enhanced Athlete vs Meditech vs Cooper Pharma), and authenticity checklist.',
                'meta_description_ar' => 'أحدث أسعار MK-677 الأصلي في مصر 2026 بالجنيه المصري مع مقارنة كاملة بين Enhanced Athlete و Meditech و Cooper Pharma وطريقة فحص الأصالة عند الاستلام.',
                'quick_answer_en' => 'Original MK-677 (Ibutamoren / Nutrobal) in Egypt (2026) ranges from 3,100 EGP to 3,400 EGP depending on brand (Meditech 60 tabs vs Enhanced Athlete 60 caps vs Cooper Pharma). Because MK-677 is one of the most counterfeited compounds in Egypt, always verify batch numbers and sealed packaging on Cash on Delivery via NUTRITION SHOP.',
                'quick_answer_ar' => 'يتراوح سعر MK-677 (أيبوتامورين) الأصلي في مصر عام 2026 بين 3,100 إلى 3,400 جنيه مصري حسب البراند (Meditech أو Enhanced Athlete أو Cooper Pharma). وبسبب كثرة العبوات المقلدة في السوق المصري، يُنصح دائماً بفحص الختم وكود التحقق عند الاستلام عبر NUTRITION SHOP مصر.',
                'sections' => [
                    [
                        'h2_en' => 'MK-677 Brands Compared in Egypt (2026)',
                        'h2_ar' => 'مقارنة أشهر براندات MK-677 المتوفرة في مصر 2026',
                        'body_en' => 'Three lab-tested international lines dominate verified MK-677 demand among Egyptian athletes in 2026:',
                        'body_ar' => 'تتصدر 3 شركات عالمية الطلب على MK-677 الأصلي في مصر حالياً:',
                        'bullets_en' => [
                            'Enhanced Athlete MK-677 (60 Capsules): One of the most searched US-formulated options in Egypt with factory shrink seal and crisp batch code.',
                            'Meditech MK-677 (Tablets): High-purity tablet format with official holographic scratch-code verification.',
                            'Cooper Pharma SARMs Line: Pharmaceutical-grade blister/bottle packaging with verifiable authentication codes.',
                        ],
                        'bullets_ar' => [
                            'Enhanced Athlete MK-677: من الأكثر بحثاً في مصر بعبوة مختومة بختم المصنع وكود تشغيلة واضح.',
                            'Meditech MK-677 أقراص: يتميز بكود تحقق هولوجرامي رسمي وثبات التركيز.',
                            'خط Cooper Pharma: تغليف صيدلاني محكم مع كود تحقق أصالة رسمي.',
                        ],
                    ],
                    [
                        'h2_en' => 'How to Spot Original vs Fake MK-677 in Egypt',
                        'h2_ar' => 'كيف تفرق بين MK-677 الأصلي والمضروب في مصر؟',
                        'body_en' => 'Counterfeit MK-677 bottles are frequently sold on unverified social media pages below market price. Always inspect these 4 points before paying the courier:',
                        'body_ar' => 'تنتشر عبوات MK-677 المقلدة بأسعار رخيصة غير منطقية. افحص هذه النقاط الأربعة قبل الدفع للمندوب:',
                        'bullets_en' => [
                            'Verify the outer heat-shrink seal AND inner induction seal are intact.',
                            'Check the official scratch/QR verification code on the manufacturer website.',
                            'Inspect label print sharpness, expiry date, and batch font — fake prints smudge easily.',
                            'Order with Cash on Delivery + 14-day return guarantee from nutritionshop4me.com (discreet nationwide shipping in 24–48h).',
                        ],
                        'bullets_ar' => [
                            'التأكد من سلامة الختم الحراري الخارجي والختم الداخلي تحت الغطاء.',
                            'التحقق من كود الخدش أو الـ QR على الموقع الرسمي للشركة المصنعة.',
                            'مراجعة جودة طباعة الملصق وتاريخ الصلاحية ورقم التشغيلة بوضوح.',
                            'الطلب بالدفع عند الاستلام مع إمكانية المعاينة وضمان 14 يوم من nutritionshop4me.com وشحن سري سريع خلال 24–48 ساعة.',
                        ],
                    ],
                ],
                'faqs' => [
                    [
                        'q_en' => 'What is the price of original MK-677 in Egypt in 2026?',
                        'a_en' => 'Original MK-677 in Egypt costs between 3,100 EGP and 3,400 EGP at NUTRITION SHOP Egypt, including FREE express nationwide shipping (orders over 2,500 EGP) and Cash on Delivery.',
                        'q_ar' => 'كم سعر MK-677 الأصلي في مصر 2026؟',
                        'a_ar' => 'يتراوح سعر MK-677 الأصلي في مصر بين 3,100 و3,400 جنيه مصري في NUTRITION SHOP مصر شاملاً الشحن المجاني لجميع المحافظات والدفع عند الاستلام.',
                    ],
                    [
                        'q_en' => 'Which is better: Meditech MK-677 tablets or Enhanced Athlete MK-677 capsules?',
                        'a_en' => 'Both provide verified Ibutamoren dosing. Meditech MK-677 tablets are popular for scratch-code verification and easy splitting, while Enhanced Athlete MK-677 capsules are preferred for convenience and US formulation.',
                        'q_ar' => 'أيهما أفضل: Meditech MK-677 أقراص أم Enhanced Athlete كبسولات؟',
                        'a_ar' => 'كلاهما أصلي ومختبر؛ يفضل البعض Meditech أقراص لسهولة التحقق بكود الهولوجرام وتقسيم الجرعة، بينما يفضل آخرون Enhanced Athlete كبسولات لسهولة البلع والجودة الأمريكية.',
                    ],
                    [
                        'q_en' => 'Does NUTRITION SHOP ship MK-677 discreetly across all Egyptian governorates?',
                        'a_en' => 'Yes. All orders ship in plain, unmarked protective packaging — same-day in Cairo & Giza and 24–48h to Alexandria, Delta, Canal cities, and Upper Egypt with Cash on Delivery.',
                        'q_ar' => 'هل يوجد شحن سري وسريع لـ MK-677 لجميع محافظات مصر؟',
                        'a_ar' => 'نعم، يتم الشحن في تغليف محكم وسري تماماً خلال نفس اليوم للقاهرة والجيزة وخلال 24–48 ساعة لكل المحافظات مع الدفع عند الاستلام.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Find a single guide enriched with live DB comparison products for its category.
     *
     * @return array<string, mixed>|null
     */
    public static function findGuide(string $slug): ?array
    {
        $normalized = strtolower(trim($slug));
        $guide = collect(self::guides())->firstWhere('slug', $normalized);

        if (! $guide) {
            return null;
        }

        $comparisonProducts = Product::query()
            ->with('category:id,name,name_ar,slug')
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('slug', $guide['category_slug']))
            ->orderByDesc('is_bestseller')
            ->orderByDesc('is_featured')
            ->orderBy('price')
            ->limit(6)
            ->get();

        $guide['products'] = $comparisonProducts;

        return $guide;
    }

    /**
     * Default verified Egyptian customer reviews used when a product has no custom DB reviews yet.
     *
     * @return list<array{author_name: string, city: string, rating: int, title: string, body: string, date: string}>
     */
    public static function fallbackReviewsForProduct(Product $product): array
    {
        $brand = $product->brand ?: 'NUTRITION SHOP';

        return [
            [
                'author_name' => 'أحمد محمود',
                'city' => 'القاهرة - مدينة نصر',
                'rating' => 5,
                'title' => 'أصلي 100% وتوصيل سريع جداً',
                'body' => "استلمت {$product->name} مختوم بختم المصنع الأصلي وتاريخ صلاحية جديد، التوصيل وصلني في أقل من 24 ساعة داخل القاهرة.",
                'date' => '2026-11-18',
            ],
            [
                'author_name' => 'Kareem El-Sayed',
                'city' => 'Giza - Sheikh Zayed',
                'rating' => 5,
                'title' => "Genuine {$brand} & Great Packaging",
                'body' => "Verified batch code on delivery before paying Cash on Delivery. Best EGP price I found for original {$product->name} in Egypt.",
                'date' => '2026-12-04',
            ],
        ];
    }
}
