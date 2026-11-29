<?php

namespace Database\Seeders;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Services\AdService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Content\Services\PageService;
use App\Modules\Core\Enums\UserStatus;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Services\CouponBatchService;
use App\Modules\Coupons\Services\PartnerService;
use App\Modules\Packages\Enums\SubscriptionSource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Services\PackageService;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Payments\Services\PaymentMethodService;
use App\Modules\Placement\Models\HomeSection;
use App\Modules\Reviews\Models\ReportReason;
use App\Modules\Reviews\Services\ReportService;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Realistic Arabic demo data so every screen has something to show: places,
 * categories with their fields, a few packages, users with different roles and
 * ads in every state. Safe to run twice (it stops if the demo admin exists)
 * and it refuses to run in production.
 *
 * Every demo account uses the password "password".
 */
class DemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@4deal.test';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo seeder never runs in production.');
        }

        $this->call([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

        if (User::query()->where('email', self::ADMIN_EMAIL)->exists()) {
            $this->command?->info('Demo data already there.');

            return;
        }

        DB::transaction(function (): void {
            $admin = $this->user('محمد طارق', self::ADMIN_EMAIL, '+201000000001', 'القاهرة');
            $admin->assignRole('super-admin');

            $moderator = $this->user('منى السيد', 'moderator@4deal.test', '+201000000002', 'الجيزة');
            $moderator->assignRole('moderator');

            $people = [
                $this->user('أحمد حسن', 'ahmed@4deal.test', '+201001112221', 'مدينة نصر'),
                $this->user('سارة إبراهيم', 'sara@4deal.test', '+201001112222', 'الإسكندرية'),
                $this->user('كريم عادل', 'karim@4deal.test', '+201001112223', 'الدقي'),
                $this->user('هالة مصطفى', 'hala@4deal.test', '+201001112224', 'المعادي'),
            ];

            $locations = $this->locations();
            $categories = $this->categories($admin);
            $packages = $this->packages($admin);

            // Ahmed is a subscriber: a Pro subscription that is already running.
            $subscription = app(SubscriptionService::class)->create($people[0], $packages['pro'], SubscriptionSource::Payment, null, null, null);
            app(SubscriptionService::class)->start($subscription->refresh());

            $this->ads($admin, $people, $categories, $locations);
            $this->homeSections();
            $this->reportReasons();
            $this->pages($admin);
            $this->notifications();
            $this->payments($admin);
            $this->reviewsAndReports($people);
        });

        // Ahmed's Corolla is paid for by his Pro subscription, so it takes a place
        // in the cars queue.
        DB::table('ads')->where('id', 1)->update([
            'funding_source' => 'package',
            'subscription_id' => DB::table('subscriptions')->value('id'),
        ]);

        // Paid ads join their category queue, so the admin placement screen has rows.
        Artisan::call('queue:sync');
    }

    /**
     * Pending reviews and reports so the admin queues have something to work on.
     *
     * @param  array<int, User>  $people
     */
    private function reviewsAndReports(array $people): void
    {
        $ads = Ad::query()->where('status', 'live')->orderBy('id')->get();
        $reviews = app(ReviewService::class);
        $reports = app(ReportService::class);
        $reason = ReportReason::query()->first();

        $comments = ['ممتاز والتعامل راقي', 'الإعلان مطابق للوصف', 'السعر عالي شوية بس الحالة كويسة'];

        foreach ($comments as $index => $comment) {
            $ad = $ads->firstWhere(fn ($candidate) => (int) $candidate->user_id !== (int) $people[$index + 1]->getKey());
            $buyer = $people[$index + 1];

            AdContactEvent::create(['ad_id' => $ad->getKey(), 'user_id' => $buyer->getKey(), 'type' => 'whatsapp']);
            $reviews->submit($ad, $buyer, ['ad_rating' => 5 - $index, 'comment' => $comment]);
        }

        foreach ([[0, 'الصور مش بتاعة الإعلان'], [1, 'السعر غير حقيقي']] as [$index, $note]) {
            $ad = $ads->firstWhere(fn ($candidate) => (int) $candidate->user_id !== (int) $people[$index]->getKey());
            $reports->report($ad, $people[$index], ['report_reason_id' => $reason?->getKey(), 'note' => $note]);
        }
    }

    private function payments(User $admin): void
    {
        $methods = app(PaymentMethodService::class);

        $methods->create([
            'name' => ['ar' => 'فودافون كاش', 'en' => 'Vodafone Cash'],
            'instructions' => ['ar' => 'حوّل المبلغ على الرقم ده وارفع صورة التحويل.', 'en' => 'Transfer the amount to this number and upload the receipt.'],
            'account_number' => '01012345678',
        ], $admin);

        $methods->create([
            'name' => ['ar' => 'إنستا باي', 'en' => 'InstaPay'],
            'instructions' => ['ar' => 'ابعت على العنوان 4deal@instapay وارفع صورة التحويل.', 'en' => 'Send to 4deal@instapay and upload the receipt.'],
            'account_number' => '4deal@instapay',
        ], $admin);

        $partner = app(PartnerService::class)->create(['name' => ['ar' => 'شريك تجريبي', 'en' => 'Demo partner']], $admin);

        app(CouponBatchService::class)->create([
            'partner_id' => $partner->getKey(),
            'name' => 'خصم الافتتاح',
            'quantity' => 3,
            'prefix' => 'OPEN',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addMonths(3)->toDateString(),
        ], $admin);
    }

    private function notifications(): void
    {
        $live = Ad::query()->with('user')->where('status', 'live')->orderBy('id')->get();

        foreach ($live->take(6) as $index => $ad) {
            $ad->user->notify(new AdApproved($ad));
        }

        // One of ahmed's notifications is already read, the rest are unread.
        $first = DB::table('notifications')->orderBy('created_at')->first();

        if ($first !== null) {
            DB::table('notifications')->where('id', $first->id)->update(['read_at' => now()]);
        }
    }

    private function pages(User $admin): void
    {
        $service = app(PageService::class);

        $pages = [
            ['about', 'page', 'عن المنصة', 'About', 'المنصة بتجمع البائع والمشتري في مكان واحد، من غير عمولة على التواصل.', 'We put buyers and sellers in one place, with no commission on contact.', true],
            ['terms', 'terms', 'الشروط والأحكام', 'Terms', 'باستخدامك المنصة بتوافق إنك مسؤول عن صحة إعلانك وإن التعامل بينك وبين المشتري مباشر.', 'By using the platform you agree you are responsible for your ad and that deals are between you and the buyer.', true],
            ['privacy', 'privacy', 'سياسة الخصوصية', 'Privacy', 'بنحتفظ بأرقام التواصل ومبنعرضهاش غير للمستخدم المسجّل.', 'We keep contact numbers and show them to signed-in users only.', true],
            ['draft-offer', 'page', 'صفحة مسودة', 'Draft page', 'لسه ما اتنشرتش.', 'Not published yet.', false],
        ];

        foreach ($pages as [$slug, $type, $titleAr, $titleEn, $bodyAr, $bodyEn, $published]) {
            $service->create([
                'slug' => $slug,
                'type' => $type,
                'title' => ['ar' => $titleAr, 'en' => $titleEn],
                'body' => ['ar' => $bodyAr, 'en' => $bodyEn],
                'is_published' => $published,
            ], $admin);
        }
    }

    private function reportReasons(): void
    {
        $reasons = [
            ['إعلان مضلل أو سعر غير حقيقي', 'Misleading ad or fake price'],
            ['محتوى مخالف أو غير لائق', 'Inappropriate content'],
            ['إعلان مكرر', 'Duplicate ad'],
            ['اشتباه في احتيال', 'Suspected fraud'],
        ];

        foreach ($reasons as $position => [$ar, $en]) {
            ReportReason::create(['name' => ['ar' => $ar, 'en' => $en], 'position' => $position + 1, 'is_active' => true]);
        }
    }

    private function homeSections(): void
    {
        $sections = [
            ['banner', ['ar' => 'بيع واشتري بسهولة', 'en' => 'Buy and sell with ease'], ['ar' => 'آلاف الإعلانات في مكان واحد، انشر إعلانك مجانًا.', 'en' => 'Thousands of ads in one place. Post yours for free.']],
            ['categories', ['ar' => 'تصفح الأقسام', 'en' => 'Browse categories'], null],
            ['ads_slider', ['ar' => 'إعلانات مميزة', 'en' => 'Featured ads'], null],
            ['text_block', ['ar' => 'ليه 4-DEAL؟', 'en' => 'Why 4-DEAL?'], ['ar' => 'منصة عربية بسيطة، التواصل مباشر مع المعلن من غير وسيط.', 'en' => 'A simple Arabic-first marketplace. Talk to the seller directly.']],
        ];

        foreach ($sections as $position => [$type, $title, $body]) {
            HomeSection::create([
                'type' => $type,
                'position' => $position + 1,
                'is_visible' => true,
                'title' => $title,
                'body' => $body,
            ]);
        }

        // Hidden on purpose: the home page must not show it.
        HomeSection::create([
            'type' => 'text_block',
            'position' => 5,
            'is_visible' => false,
            'title' => ['ar' => 'قسم مخفي', 'en' => 'Hidden section'],
            'body' => ['ar' => 'المفروض ما يظهرش.', 'en' => 'Should not show.'],
        ]);
    }

    private function user(string $name, string $email, string $mobile, string $area): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'mobile' => $mobile,
            'area' => $area,
            'password' => Hash::make('password'),
            'status' => UserStatus::Active,
        ]);
    }

    /**
     * @return array<string, Location>
     */
    private function locations(): array
    {
        $tree = [
            'cairo' => ['القاهرة', 'Cairo', ['nasr-city' => ['مدينة نصر', 'Nasr City'], 'maadi' => ['المعادي', 'Maadi'], 'heliopolis' => ['مصر الجديدة', 'Heliopolis']]],
            'giza' => ['الجيزة', 'Giza', ['dokki' => ['الدقي', 'Dokki'], 'haram' => ['الهرم', 'Haram']]],
            'alexandria' => ['الإسكندرية', 'Alexandria', ['smouha' => ['سموحة', 'Smouha'], 'miami' => ['ميامي', 'Miami']]],
        ];

        $made = [];

        foreach ($tree as $slug => [$ar, $en, $children]) {
            $parent = Location::create(['name' => ['ar' => $ar, 'en' => $en], 'slug' => $slug]);
            $made[$slug] = $parent;

            foreach ($children as $childSlug => [$childAr, $childEn]) {
                $made[$childSlug] = Location::create([
                    'parent_id' => $parent->getKey(),
                    'name' => ['ar' => $childAr, 'en' => $childEn],
                    'slug' => $childSlug,
                ]);
            }
        }

        return $made;
    }

    /**
     * @return array<string, Category>
     */
    private function categories(User $admin): array
    {
        $service = app(CategoryService::class);

        $definitions = [
            'cars' => ['سيارات', 'Cars', [
                ['model', 'short_text', 'الموديل', 'Model', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
                ['year', 'number', 'سنة الصنع', 'Year', false, true],
                ['gear', 'single_choice', 'ناقل الحركة', 'Gear', false, true],
            ]],
            'real-estate' => ['عقارات', 'Real estate', [
                ['title_deed', 'short_text', 'نوع العقار', 'Property type', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
                ['rooms', 'number', 'عدد الغرف', 'Rooms', false, true],
                ['furnished', 'yes_no', 'مفروش', 'Furnished', false, true],
            ]],
            'electronics' => ['إلكترونيات', 'Electronics', [
                ['brand', 'short_text', 'الماركة', 'Brand', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
                ['used', 'yes_no', 'مستعمل', 'Used', false, true],
            ]],
        ];

        $made = [];

        foreach ($definitions as $slug => [$ar, $en, $fields]) {
            $category = $service->create(['name' => ['ar' => $ar, 'en' => $en], 'slug' => $slug], $admin);

            foreach ($fields as $position => [$key, $type, $labelAr, $labelEn, $required, $filterable]) {
                $field = $category->fields()->create([
                    'field_type_id' => FieldType::query()->where('key', $type)->value('id'),
                    'key' => $key,
                    'label' => ['ar' => $labelAr, 'en' => $labelEn],
                    'is_required' => $required,
                    'is_filterable' => $filterable,
                    'position' => $position + 2,
                ]);

                if ($key === 'gear') {
                    $field->options()->create(['value' => 'automatic', 'name' => ['ar' => 'أوتوماتيك', 'en' => 'Automatic']]);
                    $field->options()->create(['value' => 'manual', 'name' => ['ar' => 'مانيوال', 'en' => 'Manual']]);
                }
            }

            $made[$slug] = $category->refresh();
        }

        return $made;
    }

    /**
     * @return array<string, Package>
     */
    private function packages(User $admin): array
    {
        $service = app(PackageService::class);

        return [
            'basic' => $service->create([
                'name' => ['ar' => 'الباقة الأساسية', 'en' => 'Basic'],
                'price' => 150,
                'ads_count' => 3,
                'period_days' => 30,
                'home_ads_count' => 0,
                'top_of_category' => false,
            ], $admin),
            'pro' => $service->create([
                'name' => ['ar' => 'الباقة المميزة', 'en' => 'Pro'],
                'price' => 500,
                'ads_count' => 10,
                'period_days' => 30,
                'home_ads_count' => 2,
                'top_of_category' => true,
            ], $admin),
        ];
    }

    /**
     * @param  list<User>  $people
     * @param  array<string, Category>  $categories
     * @param  array<string, Location>  $locations
     */
    private function ads(User $admin, array $people, array $categories, array $locations): void
    {
        $ads = app(AdService::class);

        // [owner index, category, location, title ar, title en, description, answers by key, state]
        $rows = [
            [0, 'cars', 'nasr-city', 'تويوتا كورولا 2020 فبريكا بالكامل', 'Toyota Corolla 2020, all original', 'عربية بحالة ممتازة، أول مالك، صيانة دورية في التوكيل، رخصة سارية لسنة كاملة.', ['model' => 'كورولا', 'price' => 685000, 'year' => 2020, 'gear' => 'automatic'], 'live'],
            [1, 'cars', 'smouha', 'هيونداي النترا 2018 مانيوال', 'Hyundai Elantra 2018, manual', 'السيارة نضيفة جدًا ومتفصلة بالدهانات الأصلية، فتحة سقف وكاميرا خلفية.', ['model' => 'النترا', 'price' => 410000, 'year' => 2018, 'gear' => 'manual'], 'live'],
            [2, 'cars', 'dokki', 'كيا سبورتاج 2022 زيرو', 'Kia Sportage 2022, like new', 'استخدام شخصي، ماشية 18 ألف كيلو فقط، ضمان ساري.', ['model' => 'سبورتاج', 'price' => 1150000, 'year' => 2022, 'gear' => 'automatic'], 'live'],
            [0, 'real-estate', 'maadi', 'شقة 3 غرف للإيجار في المعادي', '3 bedroom flat for rent in Maadi', 'شقة هادئة في شارع 9، الدور الرابع بأسانسير، قريبة من المترو والمدارس.', ['title_deed' => 'شقة', 'price' => 14000, 'rooms' => 3, 'furnished' => true], 'live'],
            [3, 'real-estate', 'haram', 'شقة للبيع 150 متر بالهرم', 'Flat for sale in Haram, 150 m²', 'تشطيب سوبر لوكس، ناصية، على شارع رئيسي، تقسيط على 5 سنين.', ['title_deed' => 'شقة', 'price' => 2100000, 'rooms' => 3, 'furnished' => false], 'live'],
            [1, 'real-estate', 'miami', 'استوديو مفروش قريب من البحر', 'Furnished studio near the sea', 'استوديو مفروش بالكامل، إيجار شهري، الفاتورة شاملة النت والمياه.', ['title_deed' => 'استوديو', 'price' => 7500, 'rooms' => 1, 'furnished' => true], 'live'],
            [2, 'electronics', 'heliopolis', 'آيفون 14 برو 256 جيجا', 'iPhone 14 Pro 256 GB', 'الجهاز بحالة الزيرو، متفتحش، معاه العلبة والشاحن والضمان.', ['brand' => 'أبل', 'price' => 52000, 'used' => true], 'live'],
            [3, 'electronics', 'dokki', 'لابتوب لينوفو ثينك باد i7', 'Lenovo ThinkPad i7', 'رامات 16 وهارد SSD 512، البطارية بتقعد 5 ساعات، استعمال مكتبي.', ['brand' => 'لينوفو', 'price' => 21500, 'used' => true], 'live'],
            [0, 'electronics', 'nasr-city', 'شاشة سامسونج 55 بوصة 4K', 'Samsung 55" 4K TV', 'شاشة سمارت جديدة في الكرتونة، فاتورة وضمان خمس سنين.', ['brand' => 'سامسونج', 'price' => 18900, 'used' => false], 'live'],
            [1, 'cars', 'miami', 'نيسان صني 2016', 'Nissan Sunny 2016', 'السيارة تحت الطلب للمعاينة، قابلة للتفاوض البسيط.', ['model' => 'صني', 'price' => 265000, 'year' => 2016, 'gear' => 'manual'], 'pending'],
            [2, 'electronics', 'maadi', 'بلايستيشن 5 مع دراعين', 'PlayStation 5 with two controllers', 'الجهاز شغال 100% ومعاه 3 ألعاب.', ['brand' => 'سوني', 'price' => 24500, 'used' => true], 'pending'],
            [3, 'real-estate', 'dokki', 'محل تجاري للإيجار', 'Shop for rent', 'محل على شارع تجاري حيوي، مساحة 40 متر، مناسب لأي نشاط.', ['title_deed' => 'محل', 'price' => 22000, 'rooms' => 1, 'furnished' => false], 'rejected'],
        ];

        foreach ($rows as [$owner, $slug, $place, $titleAr, $titleEn, $description, $answers, $state]) {
            $category = $categories[$slug];
            $fields = [];

            foreach ($category->fields()->with('fieldType')->get() as $field) {
                if (array_key_exists($field->key, $answers)) {
                    $fields[$field->getKey()] = $answers[$field->key];
                }
            }

            $ad = $ads->create($people[$owner], [
                'category_id' => $category->getKey(),
                'location_id' => $locations[$place]->getKey(),
                'title' => ['ar' => $titleAr, 'en' => $titleEn],
                'description' => ['ar' => $description],
                'fields' => $fields,
                'contact_whatsapp' => true,
                'whatsapp_number' => '+2010011122'.str_pad((string) (20 + $owner), 2, '0', STR_PAD_LEFT),
            ], ['images' => $this->images($titleEn, $slug)]);

            if ($state === 'live') {
                $ads->approve($ad->refresh(), $admin);
            } elseif ($state === 'rejected') {
                $ads->reject($ad->refresh(), $admin, 'الصور مش واضحة، ارفع صور أحسن للمحل من الداخل والخارج.');
            }
        }
    }

    /**
     * Two small drawn pictures per ad (a gradient and a simple scene for its
     * category) so cards and galleries look like real listings. Drawn here, so
     * the seeder needs no files and no network.
     *
     * @return list<UploadedFile>
     */
    private function images(string $seed, string $slug = ''): array
    {
        $palette = [[[20, 45, 78], [11, 31, 56]], [[255, 138, 39], [233, 114, 14]], [[66, 65, 69], [36, 36, 40]], [[247, 245, 242], [231, 226, 218]]];
        $files = [];

        foreach ([0, 1] as $index) {
            $w = 800;
            $h = 600;
            $image = imagecreatetruecolor($w, $h);
            [$top, $bottom] = $palette[(crc32($seed) + $index) % count($palette)];

            for ($y = 0; $y < $h; $y++) {
                $t = $y / $h;
                $c = imagecolorallocate(
                    $image,
                    (int) ($top[0] + ($bottom[0] - $top[0]) * $t),
                    (int) ($top[1] + ($bottom[1] - $top[1]) * $t),
                    (int) ($top[2] + ($bottom[2] - $top[2]) * $t),
                );
                imageline($image, 0, $y, $w, $y, $c);
            }

            $light = imagecolorallocate($image, 247, 245, 242);
            $accent = imagecolorallocate($image, 255, 138, 39);
            $dark = imagecolorallocate($image, 20, 45, 78);
            imagefilledrectangle($image, 0, 470, $w, $h, imagecolorallocatealpha($image, 0, 0, 0, 90));

            if (str_contains($slug, 'car') || str_contains($slug, 'vehicle')) {
                imagefilledrectangle($image, 140, 320, 660, 430, $light);
                imagefilledpolygon($image, [230, 320, 300, 230, 520, 230, 590, 320], $light);
                imagefilledpolygon($image, [270, 320, 315, 255, 395, 255, 395, 320], $dark);
                imagefilledpolygon($image, [415, 320, 415, 255, 505, 255, 550, 320], $dark);
                foreach ([240, 560] as $x) {
                    imagefilledellipse($image, $x, 440, 110, 110, $dark);
                    imagefilledellipse($image, $x, 440, 50, 50, $accent);
                }
            } elseif (str_contains($slug, 'real') || str_contains($slug, 'propert') || str_contains($slug, 'estate')) {
                imagefilledrectangle($image, 200, 270, 600, 450, $light);
                imagefilledpolygon($image, [170, 280, 400, 130, 630, 280], $accent);
                imagefilledrectangle($image, 370, 340, 430, 450, $dark);
                imagefilledrectangle($image, 240, 320, 320, 380, $dark);
                imagefilledrectangle($image, 480, 320, 560, 380, $dark);
            } else {
                imagefilledrectangle($image, 230, 150, 570, 450, $light);
                imagefilledrectangle($image, 250, 175, 550, 405, $dark);
                imagefilledellipse($image, 400, 428, 24, 24, $accent);
                imagefilledrectangle($image, 290, 230, 510, 250, $accent);
                imagefilledrectangle($image, 290, 280, 450, 296, $light);
                imagefilledrectangle($image, 290, 320, 480, 336, $light);
            }

            $path = tempnam(sys_get_temp_dir(), 'demo').'.png';
            imagepng($image, $path);
            imagedestroy($image);

            $files[] = new UploadedFile($path, "demo-{$index}.png", 'image/png', null, true);
        }

        return $files;
    }
}
