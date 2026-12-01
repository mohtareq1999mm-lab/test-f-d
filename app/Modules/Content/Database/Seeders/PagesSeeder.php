<?php

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Services\PageService;
use App\Modules\Core\Models\User;
use Illuminate\Database\Seeder;

/**
 * The pages every install needs: about, terms, privacy, help and safety tips.
 * They are written by the first super admin, so run the admin seeder first.
 */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->role('super-admin', 'api')->orderBy('id')->first();

        if ($admin === null) {
            $this->command?->warn('Pages skipped: there is no super admin yet.');

            return;
        }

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
        ];

        foreach ($pages as [$slug, $type, $titleAr, $titleEn, $bodyAr, $bodyEn, $published]) {
            if (Page::query()->where('slug', $slug)->exists()) {
                continue;
            }

            $service->create([
                'slug' => $slug,
                'type' => $type,
                'title' => ['ar' => $titleAr, 'en' => $titleEn],
                'body' => ['ar' => $bodyAr, 'en' => $bodyEn],
                'is_published' => $published,
            ], $admin);
        }
    }
}
