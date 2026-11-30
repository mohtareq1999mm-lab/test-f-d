<?php

namespace Database\Seeders;

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Services\AdService;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Content\Services\PageService;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Services\CouponBatchService;
use App\Modules\Coupons\Services\PartnerService;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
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
                $this->user('ياسر فؤاد', 'yasser@4deal.test', '+201001112225', 'الشيخ زايد'),
                $this->user('نادين علي', 'nadine@4deal.test', '+201001112226', 'القاهرة الجديدة'),
                $this->user('عمر خالد', 'omar@4deal.test', '+201001112227', 'سموحة'),
                $this->user('مريم سمير', 'mariam@4deal.test', '+201001112228', 'مصر الجديدة'),
                $this->user('طارق منصور', 'tarek@4deal.test', '+201001112229', 'الهرم'),
                $this->user('دينا رشاد', 'dina@4deal.test', '+201001112230', 'سيدي جابر'),
                $this->user('إسلام جمال', 'islam@4deal.test', '+201001112231', 'مدينة نصر'),
                $this->user('فاطمة الزهراء', 'fatma@4deal.test', '+201001112232', 'الدقي'),
            ];

            foreach (DemoCatalog::USERS as $index => [$name, $prefix]) {
                $people[] = $this->user($name, $prefix.'@4deal.test', '+2010011123'.str_pad((string) (10 + $index), 2, '0', STR_PAD_LEFT), DemoCatalog::AREAS[$index % count(DemoCatalog::AREAS)]);
            }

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
            $this->reviewsAndReports($people, $admin);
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
    private function reviewsAndReports(array $people, User $admin): void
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

        // More approved reviews so ad pages and ratings look lived in.
        $more = [
            [5, 'ممتاز جدًا، البائع محترم والإعلان مطابق للصور'],
            [4, 'تعامل كويس وسريع في الرد'],
            [5, 'اتفقنا على السعر بسهولة والحالة زي الوصف'],
            [4, 'المنتج كويس بس التسليم اتأخر شوية'],
            [5, 'أنصح بالتعامل معه، أمين وواضح'],
            [3, 'مقبول، كنت متوقع حالة أحسن شوية'],
        ];
        $liveAds = Ad::query()->where('status', 'live')->orderBy('id')->get();

        foreach ($more as $index => [$stars, $comment]) {
            foreach ([0, 7, 13, 19, 26] as $step) {
                $ad = $liveAds->get(($index * 9 + $step) % $liveAds->count());
                $buyer = $people[12 + (($index * 5 + $step) % 22)];

                if ((int) $ad->user_id === (int) $buyer->getKey()) {
                    continue;
                }

                AdContactEvent::create(['ad_id' => $ad->getKey(), 'user_id' => $buyer->getKey(), 'type' => 'whatsapp']);

                try {
                    $review = $reviews->submit($ad, $buyer, ['ad_rating' => $stars, 'comment' => $comment]);
                    $reviews->approve($review, $admin);
                } catch (\Throwable) {
                    // A buyer reviews an ad once; a repeat pair is skipped.
                }
            }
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
            ['about', 'page', 'عن المنصة', 'About',
                "4-DEAL منصة إعلانات مبوبة بتجمع البائع والمشتري في مكان واحد، من غير عمولة على التواصل.\n\nبدأنا عشان نخلي البيع والشراء أسهل وأأمن: كل إعلان بيتراجع قبل ما يظهر، وأرقام التواصل بتظهر للمستخدم المسجّل بس.\n\nبتلاقي عندنا سيارات وعقارات وإلكترونيات وأثاث وأزياء ووظائف وخدمات في كل المحافظات، وتقدر تنشر إعلانك مجانًا في دقايق.",
                "4-DEAL is a classifieds platform that puts buyers and sellers in one place, with no commission on contact.\n\nEvery ad is reviewed before it shows, and contact numbers are shown to signed-in users only.\n\nFind cars, property, electronics, furniture, fashion, jobs and services across Egypt, and post your own ad for free in minutes.", true],
            ['terms', 'terms', 'الشروط والأحكام', 'Terms',
                "باستخدامك المنصة بتوافق على الشروط دي:\n\n1. إنت مسؤول عن صحة بيانات إعلانك وصوره.\n2. ممنوع نشر سلع أو خدمات مخالفة للقانون.\n3. التعامل المالي بينك وبين المشتري مباشر، والمنصة مش طرف فيه.\n4. من حقنا نرفض أو نوقف أي إعلان مخالف.\n5. الإعلان المجاني بيخضع للحد المسموح لكل مستخدم، والباقات بتزود الحد وبتدي أولوية في الظهور.",
                "By using the platform you agree to these terms:\n\n1. You are responsible for the accuracy of your ad and its photos.\n2. Illegal goods or services are not allowed.\n3. Payment is between you and the buyer. The platform is not a party to it.\n4. We may reject or pause any ad that breaks the rules.\n5. Free ads follow the per-user allowance. Packages raise the limit and add placement.", true],
            ['privacy', 'privacy', 'سياسة الخصوصية', 'Privacy',
                "بنحترم خصوصيتك:\n\n- بنحتفظ بأرقام التواصل ومبنعرضهاش غير للمستخدم المسجّل.\n- مبنبيعش بياناتك لأي طرف.\n- بنستخدم بيانات الحساب بس لتشغيل الخدمة وإرسال التنبيهات.\n- تقدر تطلب تعديل بياناتك من صفحة حسابي في أي وقت.",
                "We respect your privacy:\n\n- Contact numbers are shown to signed-in users only.\n- We never sell your data.\n- Account data is used only to run the service and send notifications.\n- You can edit your data from your account page at any time.", true],
            ['help', 'page', 'مركز المساعدة', 'Help center',
                "إزاي أنشر إعلان؟\nسجّل دخولك واضغط انشر إعلان، اختار القسم وأضف الصور والتفاصيل وابعته للمراجعة. بيظهر بعد الموافقة.\n\nليه إعلاني لسه مظهرش؟\nكل إعلان بيتراجع قبل النشر. لو اترفض هتلاقي السبب في تنبيهاتك وتقدر تعدّله وتبعته تاني.\n\nإزاي أزود عدد إعلاناتي؟\nمن صفحة الباقات اختار الباقة المناسبة وابعت طلب الدفع.\n\nإزاي أبلّغ عن إعلان مشبوه؟\nمن صفحة الإعلان اضغط بلّغ عن الإعلان واكتب السبب.",
                "How do I post an ad?\nSign in, press Post an ad, pick a category, add photos and details, then send it for review. It shows after approval.\n\nWhy is my ad not visible yet?\nEvery ad is reviewed first. If it is rejected, the reason is in your notifications and you can edit and resend it.\n\nHow do I get more ads?\nChoose a package on the packages page and send a payment request.\n\nHow do I report a suspicious ad?\nOpen the ad and press Report this ad.", true],
            ['safety', 'page', 'نصائح الأمان', 'Safety tips',
                "- قابل البائع في مكان عام ومعاينة المنتج قبل الدفع.\n- متحوّلش فلوس مقدمًا لشخص متعرفوش.\n- اتأكد من أوراق السيارة أو العقار قبل أي اتفاق.\n- لو السعر أقل بكتير من السوق، خد بالك.\n- بلّغنا عن أي إعلان مشبوه من صفحة الإعلان.",
                "- Meet the seller in a public place and inspect the item before paying.\n- Do not send money in advance to someone you do not know.\n- Check the papers of a car or property before any deal.\n- Be careful when a price is far below the market.\n- Report any suspicious ad from its page.", true],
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
            'cairo' => ['القاهرة', 'Cairo', ['nasr-city' => ['مدينة نصر', 'Nasr City'], 'maadi' => ['المعادي', 'Maadi'], 'heliopolis' => ['مصر الجديدة', 'Heliopolis'], 'new-cairo' => ['القاهرة الجديدة', 'New Cairo']]],
            'giza' => ['الجيزة', 'Giza', ['dokki' => ['الدقي', 'Dokki'], 'haram' => ['الهرم', 'Haram'], 'sheikh-zayed' => ['الشيخ زايد', 'Sheikh Zayed']]],
            'alexandria' => ['الإسكندرية', 'Alexandria', ['smouha' => ['سموحة', 'Smouha'], 'miami' => ['ميامي', 'Miami'], 'sidi-gaber' => ['سيدي جابر', 'Sidi Gaber']]],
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
            'furniture' => ['أثاث ومنزل', 'Furniture', [
                ['item', 'short_text', 'نوع القطعة', 'Item', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
                ['used', 'yes_no', 'مستعمل', 'Used', false, true],
            ]],
            'fashion' => ['موضة وأزياء', 'Fashion', [
                ['brand', 'short_text', 'الماركة', 'Brand', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
                ['size', 'short_text', 'المقاس', 'Size', false, false],
            ]],
            'jobs' => ['وظائف', 'Jobs', [
                ['company', 'short_text', 'الشركة', 'Company', true, false],
                ['price', 'number', 'المرتب الشهري', 'Monthly salary', true, true],
            ]],
            'services' => ['خدمات', 'Services', [
                ['service', 'short_text', 'نوع الخدمة', 'Service', true, false],
                ['price', 'number', 'السعر', 'Price', true, true],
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
            [4, 'cars', 'sheikh-zayed', 'هيونداي توسان 2021 فل كامل', 'Hyundai Tucson 2021, full options', 'ماشية 32 ألف، صيانة توكيل، فتحة سقف وكاميرات 360.', ['model' => 'توسان', 'price' => 890000, 'year' => 2021, 'gear' => 'automatic'], 'live'],
            [5, 'cars', 'new-cairo', 'ميني كوبر 2019 حالة ممتازة', 'Mini Cooper 2019, excellent condition', 'عربية كيوت وحالتها زي الجديد، أول مالك.', ['model' => 'كوبر', 'price' => 760000, 'year' => 2019, 'gear' => 'automatic'], 'live'],
            [6, 'cars', 'sidi-gaber', 'فيات تيبو 2020 مانيوال', 'Fiat Tipo 2020, manual', 'اقتصادية في البنزين، رخصة سارية، قابلة للفحص.', ['model' => 'تيبو', 'price' => 345000, 'year' => 2020, 'gear' => 'manual'], 'live'],
            [7, 'cars', 'heliopolis', 'شيفروليه أوبترا 2014', 'Chevrolet Optra 2014', 'عربية عملية للعيلة، تكييف شغال وفرش جلد.', ['model' => 'أوبترا', 'price' => 215000, 'year' => 2014, 'gear' => 'manual'], 'live'],
            [8, 'real-estate', 'sheikh-zayed', 'فيلا للبيع في الشيخ زايد', 'Villa for sale in Sheikh Zayed', 'فيلا 400 متر على حديقة، تشطيب كامل، كمبوند بأمن 24 ساعة.', ['title_deed' => 'فيلا', 'price' => 11500000, 'rooms' => 5, 'furnished' => false], 'live'],
            [9, 'real-estate', 'new-cairo', 'شقة للإيجار في التجمع', 'Flat for rent in New Cairo', 'شقة 2 غرف مفروشة بالكامل، قريبة من الجامعة الأمريكية.', ['title_deed' => 'شقة', 'price' => 16500, 'rooms' => 2, 'furnished' => true], 'live'],
            [10, 'real-estate', 'sidi-gaber', 'شقة بحري على البحر', 'Sea-view flat in Alexandria', 'شقة 120 متر، الدور السادس، بلكونة على البحر مباشرة.', ['title_deed' => 'شقة', 'price' => 1850000, 'rooms' => 3, 'furnished' => false], 'live'],
            [11, 'real-estate', 'heliopolis', 'مكتب إداري للإيجار', 'Office for rent', 'مكتب 80 متر في مصر الجديدة، مناسب لشركة صغيرة.', ['title_deed' => 'مكتب', 'price' => 18000, 'rooms' => 3, 'furnished' => false], 'live'],
            [4, 'electronics', 'new-cairo', 'لابتوب ديل XPS 15', 'Dell XPS 15 laptop', 'رام 32 وكارت شاشة منفصل، البطارية ممتازة.', ['brand' => 'ديل', 'price' => 41000, 'used' => true], 'live'],
            [5, 'electronics', 'dokki', 'سامسونج جالاكسي S23', 'Samsung Galaxy S23', '256 جيجا، لون أسود، معاه الكفر والشاحن الأصلي.', ['brand' => 'سامسونج', 'price' => 27500, 'used' => true], 'live'],
            [6, 'electronics', 'smouha', 'كاميرا كانون EOS R50', 'Canon EOS R50 camera', 'جديدة متفتحتش، معاها عدسة 18-45.', ['brand' => 'كانون', 'price' => 36000, 'used' => false], 'live'],
            [7, 'electronics', 'maadi', 'ساعة آبل ووتش سيريس 9', 'Apple Watch Series 9', 'حجم 45 ملي، حالة الزيرو بالعلبة.', ['brand' => 'أبل', 'price' => 16500, 'used' => true], 'live'],
            [8, 'furniture', 'sheikh-zayed', 'غرفة نوم كاملة خشب زان', 'Solid wood bedroom set', 'سرير ودولاب 6 ضلف وتسريحة، الحالة ممتازة.', ['item' => 'غرفة نوم', 'price' => 38000, 'used' => true], 'live'],
            [9, 'furniture', 'new-cairo', 'ركنة مودرن 5 أفراد', 'Modern corner sofa', 'قماش مقاوم للبقع، لون رمادي، متفصلة جديدة.', ['item' => 'ركنة', 'price' => 14500, 'used' => false], 'live'],
            [10, 'furniture', 'smouha', 'سفرة 8 كراسي', 'Dining table with 8 chairs', 'سفرة رخام مع 8 كراسي مريحة، استخدام خفيف.', ['item' => 'سفرة', 'price' => 22000, 'used' => true], 'live'],
            [11, 'furniture', 'haram', 'مكتب خشب مع كرسي', 'Wooden desk with chair', 'مكتب 140 سم بأدراج، مناسب للشغل من البيت.', ['item' => 'مكتب', 'price' => 4800, 'used' => true], 'live'],
            [4, 'fashion', 'new-cairo', 'جاكيت جلد طبيعي', 'Genuine leather jacket', 'مقاس L، لبسته مرة واحدة، لون بني غامق.', ['brand' => 'زارا', 'price' => 3200, 'size' => 'L'], 'live'],
            [5, 'fashion', 'nasr-city', 'فستان سهرة أسود', 'Black evening dress', 'مقاس M، استخدام مناسبة واحدة، متنضف ومتكوي.', ['brand' => 'ماسيمو دوتي', 'price' => 2400, 'size' => 'M'], 'live'],
            [6, 'fashion', 'dokki', 'حذاء رياضي نايك اير', 'Nike Air sneakers', 'مقاس 43، أصلي، الكرتونة موجودة.', ['brand' => 'نايك', 'price' => 2900, 'size' => '43'], 'live'],
            [7, 'jobs', 'nasr-city', 'مطلوب محاسب خبرة 3 سنين', 'Accountant wanted, 3 years experience', 'شركة تجارة في مدينة نصر، دوام كامل وتأمينات.', ['company' => 'شركة النيل للتجارة', 'price' => 14000], 'live'],
            [8, 'jobs', 'sheikh-zayed', 'مطلوب مندوب مبيعات', 'Sales representative wanted', 'عمولة ومرتب ثابت، المطلوب خبرة في البيع الميداني.', ['company' => 'مجموعة الأمل', 'price' => 9000], 'live'],
            [9, 'jobs', 'smouha', 'مصمم جرافيك دوام جزئي', 'Part-time graphic designer', 'مطلوب مصمم بيشتغل على فوتوشوب وإليستريتور.', ['company' => 'استوديو بكسل', 'price' => 7000], 'live'],
            [10, 'services', 'maadi', 'سباك وكهربائي صيانة منازل', 'Plumber and electrician', 'أعمال صيانة وتأسيس، خدمة 24 ساعة وضمان على الشغل.', ['service' => 'صيانة منزلية', 'price' => 250], 'live'],
            [11, 'services', 'dokki', 'نقل أثاث مع فك وتركيب', 'Furniture moving with assembly', 'سيارات نقل مجهزة وعمال محترفين، معاينة مجانية.', ['service' => 'نقل أثاث', 'price' => 1800], 'live'],
            [4, 'services', 'haram', 'دروس خصوصية رياضيات', 'Private maths lessons', 'مدرس خبرة 10 سنين، ثانوية عامة ودولي.', ['service' => 'دروس خصوصية', 'price' => 200], 'live'],
            [5, 'services', 'new-cairo', 'تصوير مناسبات وأفراح', 'Event photography', 'تصوير فوتوغرافي وفيديو، ألبوم وفلاشة مع الباقة.', ['service' => 'تصوير', 'price' => 6500], 'live'],
        ];

        $rows = array_merge($rows, DemoCatalog::rows());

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

    /** Real photographs (Pexels license, see docs/PHOTO-CREDITS.md) per ad, by English title. */
    private const PHOTOS = [
        'Toyota Corolla 2020, all original' => 0,
        'Hyundai Elantra 2018, manual' => 1,
        'Kia Sportage 2022, like new' => 2,
        'Nissan Sunny 2016' => 3,
        'Hyundai Tucson 2021, full options' => 4,
        'Mini Cooper 2019, excellent condition' => 5,
        'Fiat Tipo 2020, manual' => 6,
        'Chevrolet Optra 2014' => 7,
        '3 bedroom flat for rent in Maadi' => 8,
        'Flat for sale in Haram, 150 m²' => 9,
        'Furnished studio near the sea' => 10,
        'Shop for rent' => 11,
        'Villa for sale in Sheikh Zayed' => 12,
        'Flat for rent in New Cairo' => 13,
        'Sea-view flat in Alexandria' => 14,
        'Office for rent' => 15,
        'iPhone 14 Pro 256 GB' => 16,
        'Lenovo ThinkPad i7' => 17,
        'Samsung 55" 4K TV' => 18,
        'PlayStation 5 with two controllers' => 19,
        'Dell XPS 15 laptop' => 20,
        'Samsung Galaxy S23' => 21,
        'Canon EOS R50 camera' => 22,
        'Apple Watch Series 9' => 23,
        'Solid wood bedroom set' => 24,
        'Modern corner sofa' => 25,
        'Dining table with 8 chairs' => 26,
        'Wooden desk with chair' => 27,
        'Genuine leather jacket' => 28,
        'Black evening dress' => 29,
        'Nike Air sneakers' => 30,
        'Accountant wanted, 3 years experience' => 31,
        'Sales representative wanted' => 32,
        'Part-time graphic designer' => 33,
        'Plumber and electrician' => 34,
        'Furniture moving with assembly' => 35,
        'Private maths lessons' => 36,
        'Event photography' => 37,
    ];

    /**
     * Two pictures per ad: real photographs when the ad has them, else (a gradient and a simple scene for its
     * category) so cards and galleries look like real listings. Drawn here, so
     * the seeder needs no files and no network.
     *
     * @return list<UploadedFile>
     */
    private function images(string $seed, string $slug = ''): array
    {
        $palette = [[[20, 45, 78], [11, 31, 56]], [[255, 138, 39], [233, 114, 14]], [[66, 65, 69], [36, 36, 40]], [[247, 245, 242], [231, 226, 218]]];
        $files = [];

        if (array_key_exists($seed, self::PHOTOS) || array_key_exists($seed, DemoCatalog::PHOTOS)) {
            foreach ([0, 1] as $index) {
                $source = __DIR__.'/photos/ad-'.(self::PHOTOS[$seed] ?? DemoCatalog::PHOTOS[$seed]).'-'.$index.'.jpg';
                $copy = tempnam(sys_get_temp_dir(), 'photo').'.jpg';
                copy($source, $copy);
                $files[] = new UploadedFile($copy, "photo-{$index}.jpg", 'image/jpeg', null, true);
            }

            return $files;
        }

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

            // On a pale background the pale shapes would vanish, so swap the pair.
            $paleBackground = (crc32($seed) + $index) % count($palette) === 3;
            $light = $paleBackground ? imagecolorallocate($image, 20, 45, 78) : imagecolorallocate($image, 247, 245, 242);
            $accent = imagecolorallocate($image, 255, 138, 39);
            $dark = $paleBackground ? imagecolorallocate($image, 247, 245, 242) : imagecolorallocate($image, 20, 45, 78);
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
            } elseif (str_contains($slug, 'furniture')) {
                imagefilledrectangle($image, 180, 270, 620, 380, $accent);
                imagefilledrectangle($image, 220, 200, 580, 290, $light);
                imagefilledrectangle($image, 150, 290, 210, 400, $accent);
                imagefilledrectangle($image, 590, 290, 650, 400, $accent);
                imagefilledrectangle($image, 210, 390, 230, 440, $dark);
                imagefilledrectangle($image, 570, 390, 590, 440, $dark);
            } elseif (str_contains($slug, 'fashion')) {
                imagefilledpolygon($image, [300, 150, 400, 190, 500, 150, 590, 230, 530, 280, 500, 262, 500, 440, 300, 440, 300, 262, 270, 280, 210, 230], $light);
                imagefilledrectangle($image, 396, 190, 404, 440, $accent);
            } elseif (str_contains($slug, 'services')) {
                // A house with a wrench across it: home repair and services.
                imagefilledpolygon($image, [150, 260, 330, 120, 510, 260], $light);
                imagefilledrectangle($image, 190, 260, 470, 450, $light);
                imagefilledrectangle($image, 300, 340, 360, 450, $dark);
                imagefilledrectangle($image, 220, 290, 270, 340, $dark);
                imagefilledrectangle($image, 390, 290, 440, 340, $dark);
                imagefilledpolygon($image, [470, 250, 500, 280, 330, 450, 300, 420], $accent);
                imagefilledellipse($image, 495, 255, 100, 100, $accent);
                imagefilledpolygon($image, [470, 205, 520, 255, 548, 227, 498, 177], $dark);
            } elseif (str_contains($slug, 'jobs')) {
                imagefilledellipse($image, 250, 210, 90, 90, $light);
                imagefilledpolygon($image, [170, 330, 330, 330, 340, 450, 160, 450], $light);
                imagefilledrectangle($image, 380, 280, 650, 450, $accent);
                imagefilledrectangle($image, 480, 230, 550, 285, $light);
                imagefilledrectangle($image, 492, 242, 538, 285, $accent);
                imagefilledrectangle($image, 380, 350, 650, 366, $dark);
                imagefilledrectangle($image, 500, 340, 530, 376, $light);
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
