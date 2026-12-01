<?php

namespace Database\Seeders;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Services\FreeGrantService;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Ads\Services\AdService;
use App\Modules\Analytics\Services\AdVisitService;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Services\ReminderService;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Services\HomePlacements;
use App\Modules\Reviews\Models\ReportReason;
use App\Modules\Reviews\Services\ReportService;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Database\Seeder;

/**
 * Life on top of the ads: visits and contact clicks, the home page slots, the
 * ads that ended, paused or were suspended, reviews and reports in every state,
 * a subscription that ended and one that is about to, the reminders they send,
 * and the free-place renewal runs. Runs from the demo seeder, last.
 */
class DemoActivitySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->role('super-admin', 'api')->orderBy('id')->firstOrFail();

        $this->subscriptions();
        $this->homePage($admin);
        $this->adStates($admin);
        $this->visitsAndContacts();
        $this->reviewsAndReports($admin);
        $this->freeGrants($admin);
    }

    private function user(string $name): User
    {
        return User::query()->where('email', $name.'@4deal.test')->firstOrFail();
    }

    /** Yasser's Basic subscription ended, Ahmed's Pro one is about to, so both send a reminder. */
    private function subscriptions(): void
    {
        $service = app(SubscriptionService::class);

        $yasser = Subscription::query()->where('user_id', $this->user('yasser')->getKey())->first();
        $yasser?->forceFill(['starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10)])->save();
        $yasser && $service->end($yasser->refresh());

        $ahmed = Subscription::query()->where('user_id', $this->user('ahmed')->getKey())->first();
        $ahmed?->forceFill(['starts_at' => now()->subDays(27), 'ends_at' => now()->addDays(3)])->save();

        app(ReminderService::class)->sendDue();
    }

    private function homePage(User $admin): void
    {
        $placements = app(HomePlacements::class);

        foreach ($placements->eligible()->groupBy('subscription_id') as $ads) {
            foreach ($ads->take(2) as $index => $ad) {
                try {
                    $placements->place($ad, now()->subDay(), now()->addDays(6 + $index), $admin);
                } catch (\Throwable) {
                    // The package has no room left for another ad.
                }
            }
        }

        // The admin promotes one free ad by hand, and one slot that already ran its course.
        $free = Ad::query()->where('status', AdStatus::Live)->where('funding_source', 'free')->orderBy('id')->skip(3)->first();
        $placements->place($free, now()->subDay(), now()->addDays(3), $admin, true);

        $past = Ad::query()->where('status', AdStatus::Live)->where('funding_source', 'free')->orderBy('id')->skip(5)->first();
        HomePlacement::query()->create([
            'ad_id' => $past->getKey(),
            'starts_at' => now()->subDays(14)->startOfHour(),
            'ends_at' => now()->subDays(7)->startOfHour(),
            'position' => 99,
            'is_override' => true,
            'created_by' => $admin->getKey(),
        ]);
    }

    /** One paused, one expired, one suspended, so every ad state exists. */
    private function adStates(User $admin): void
    {
        $ads = app(AdService::class);
        $live = Ad::query()->where('status', AdStatus::Live)->where('funding_source', 'free')->orderBy('id')->get();

        $ads->pause($live[10], $this->user('hala'));
        $live[12]->forceFill(['status' => AdStatus::Expired, 'expires_at' => now()->subDays(2)])->save();
        $ads->suspend($live[14], 'الإعلان مخالف لسياسة المنصة بعد بلاغات متكررة.', $admin);
    }

    private function visitsAndContacts(): void
    {
        $visits = app(AdVisitService::class);
        $browser = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36';
        $buyers = User::query()->where('email', 'like', '%@4deal.test')->orderBy('id')->limit(30)->get();

        foreach (Ad::query()->where('status', AdStatus::Live)->orderBy('id')->get() as $index => $ad) {
            // 4 to 34 anonymous visitors per ad, some returning for a second view.
            $anonymous = 4 + (($index * 7) % 31);

            for ($visitor = 1; $visitor <= $anonymous; $visitor++) {
                $visits->record($ad, null, "demo-{$ad->getKey()}-{$visitor}", $browser);

                if ($visitor % 4 === 0) {
                    $visits->record($ad, null, "demo-{$ad->getKey()}-{$visitor}", $browser);
                }
            }

            // Signed-in users, and a crawler the counter must ignore.
            foreach ($buyers->slice($index % 10, 3) as $buyer) {
                $visits->record($ad, $buyer, null, $browser);
            }

            $visits->record($ad, null, "bot-{$ad->getKey()}", 'Googlebot/2.1 (+http://www.google.com/bot.html)');

            foreach ([AdContactEvent::TYPE_REVEAL, AdContactEvent::TYPE_WHATSAPP, AdContactEvent::TYPE_CALL] as $step => $type) {
                foreach ($buyers->slice(($index + $step) % 20, 1 + ($index + $step) % 3) as $buyer) {
                    if ((int) $buyer->getKey() !== (int) $ad->user_id) {
                        AdContactEvent::create(['ad_id' => $ad->getKey(), 'user_id' => $buyer->getKey(), 'type' => $type]);
                    }
                }
            }
        }
    }

    /** Reviews waiting, approved and rejected; reports open, handled and one that suspended an ad. */
    private function reviewsAndReports(User $admin): void
    {
        $reviews = app(ReviewService::class);
        $reports = app(ReportService::class);
        $liveAds = Ad::query()->where('status', AdStatus::Live)->orderBy('id')->get();
        $buyers = User::query()->where('email', 'like', '%@4deal.test')->orderBy('id')->skip(12)->limit(20)->get();

        $comments = [
            [2, 'الإعلان مش مطابق للوصف خالص'],
            [1, 'البائع مردش عليا بعد ما اتفقنا'],
            [4, 'تعامل كويس، بس السعر كان قابل للتفاوض أكتر'],
            [5, 'تجربة ممتازة وأنصح بيه'],
            [3, 'عادي، مفيش مشاكل'],
            [5, 'سريع وأمين وحالة المنتج زي الصور'],
        ];

        foreach ($comments as $index => [$stars, $comment]) {
            $ad = $liveAds[40 + $index * 3];
            $buyer = $buyers[$index];

            if ((int) $ad->user_id === (int) $buyer->getKey()) {
                continue;
            }

            AdContactEvent::create(['ad_id' => $ad->getKey(), 'user_id' => $buyer->getKey(), 'type' => AdContactEvent::TYPE_WHATSAPP]);
            $review = $reviews->submit($ad, $buyer, ['ad_rating' => $stars, 'comment' => $comment]);

            // The first two are rejected, the next two stay waiting, the rest are approved.
            if ($index < 2) {
                $reviews->reject($review, $admin, 'التقييم فيه كلام مش مناسب.');
            } elseif ($index >= 4) {
                $reviews->approve($review, $admin);
            }
        }

        $reason = ReportReason::query()->orderBy('position')->get();
        $reporters = User::query()->where('email', 'like', '%@4deal.test')->orderBy('id')->skip(20)->limit(6)->get();

        $raised = [];

        foreach ([[0, 20, 'السعر أقل من السوق بكتير وصاحب الإعلان بيطلب تحويل مقدم'], [1, 25, 'الإعلان متكرر أكتر من مرة'], [3, 30, 'بيطلب فلوس قبل المعاينة'], [2, 35, 'صور الإعلان مأخوذة من النت']] as $index => [$reasonIndex, $adIndex, $note]) {
            $ad = $liveAds[$adIndex];
            $reporter = $reporters[$index];

            if ((int) $ad->user_id === (int) $reporter->getKey()) {
                continue;
            }

            $raised[] = $reports->report($ad, $reporter, ['report_reason_id' => $reason[$reasonIndex]->getKey(), 'note' => $note]);
        }

        // The first is handled with a note, the second suspends its ad, the rest stay open.
        if (isset($raised[0])) {
            $reports->handle($raised[0], $admin, 'تم التواصل مع المعلن وتعديل السعر.');
        }

        if (isset($raised[1])) {
            $reports->suspend($raised[1], $admin, 'إعلان مكرر، اتوقف.');
        }
    }

    /** One finished free-place renewal run, plus two older ones that did not finish cleanly. */
    private function freeGrants(User $admin): void
    {
        FreeGrant::query()->create([
            'granted_by' => $admin->getKey(),
            'status' => GrantStatus::Completed,
            'total_users' => 12,
            'granted_count' => 12,
            'started_at' => now()->subMonths(2),
            'finished_at' => now()->subMonths(2)->addMinutes(2),
        ]);

        FreeGrant::query()->create([
            'granted_by' => $admin->getKey(),
            'status' => GrantStatus::Abandoned,
            'total_users' => 20,
            'granted_count' => 7,
            'started_at' => now()->subMonth(),
            'finished_at' => now()->subMonth()->addMinutes(9),
        ]);

        app(FreeGrantService::class)->start($admin, true);
    }
}
