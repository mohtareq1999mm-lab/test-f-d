<?php

namespace Database\Seeders;

use App\Modules\Core\Models\User;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Services\PaymentRequestService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Money side of the demo: payment requests in every state (waiting, approved,
 * rejected), with and without a coupon, the invoices and subscriptions the
 * approvals create, and a subscription an admin gave away. Runs from the demo
 * seeder, after the packages, methods and coupons exist.
 */
class DemoBillingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->role('super-admin', 'api')->orderBy('id')->firstOrFail();
        $requests = app(PaymentRequestService::class);
        $methods = PaymentMethod::query()->where('is_enabled', true)->orderBy('id')->get();
        $package = fn (string $slug) => Package::query()->where('slug', $slug)->firstOrFail();
        $user = fn (string $name) => User::query()->where('email', $name.'@4deal.test')->firstOrFail();
        $code = fn (string $prefix, int $nth) => Coupon::query()->where('code', 'like', $prefix.'%')->orderBy('id')->skip($nth)->value('code');

        $submit = fn (string $who, string $slug, int $method, ?string $coupon = null, ?string $note = null) => $requests->submit($user($who), array_filter([
            'package_id' => $package($slug)->getKey(),
            'payment_method_id' => $methods[$method]->getKey(),
            'coupon_code' => $coupon,
            'note' => $note,
        ]), $this->receipt($who.$slug));

        // Approved: each one makes a subscription and an invoice.
        $requests->approve($submit('ahmed', 'pro', 1, $code('OPEN', 0), 'حولت من حساب إنستا باي'), $admin);
        $requests->approve($submit('sara', 'standard', 0), $admin);
        $requests->approve($submit('karim', 'premium', 0, $code('SAVE', 0)), $admin);
        $requests->approve($submit('yasser', 'basic', 1), $admin);
        $requests->approve($submit('fatma', 'standard', 0, $code('OPEN', 1)), $admin);

        // Waiting for the admin, one of them holding a coupon.
        $submit('nadine', 'pro', 1, $code('OPEN', 2), 'من فضلكم فعّلوا الباقة بسرعة');
        $submit('omar', 'standard', 0);
        $submit('islam', 'premium', 1);

        // Rejected: one releases the coupon it held.
        $requests->reject($submit('mariam', 'premium', 0, $code('OPEN', 3)), $admin, 'صورة التحويل غير واضحة، ارفع صورة أوضح للإيصال.');
        $requests->reject($submit('tarek', 'basic', 1), $admin, 'المبلغ المحوّل أقل من سعر الباقة.');

        // A gift from the admin: running already, no payment behind it.
        app(SubscriptionService::class)->create(
            $user('dina'),
            $package('standard'),
            SubscriptionSource::AdminGift,
            $admin,
            now()->subDays(5),
            null,
            'هدية للمعلنين المميزين',
        );
    }

    /** A simple transfer receipt picture, drawn here so the seeder needs no files. */
    private function receipt(string $seed): UploadedFile
    {
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 250, 250, 248));
        $navy = imagecolorallocate($image, 20, 45, 78);
        $orange = imagecolorallocate($image, 255, 138, 39);
        $grey = imagecolorallocate($image, 205, 205, 205);

        imagefilledrectangle($image, 0, 0, 600, 110, $navy);
        imagefilledellipse($image, 300, 190, 90, 90, $orange);
        imagefilledrectangle($image, 285, 190, 295, 205, imagecolorallocate($image, 255, 255, 255));
        imagefilledpolygon($image, [273, 192, 283, 202, 307, 172, 301, 166, 283, 188, 279, 184], imagecolorallocate($image, 255, 255, 255));

        foreach (range(0, 6) as $row) {
            $y = 280 + $row * 70;
            imagefilledrectangle($image, 60, $y, 240, $y + 14, $grey);
            imagefilledrectangle($image, 330, $y, 330 + 100 + (crc32($seed.$row) % 110), $y + 14, $navy);
        }

        imagefilledrectangle($image, 60, 740, 540, 744, $grey);

        $path = tempnam(sys_get_temp_dir(), 'receipt').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, 'receipt.png', 'image/png', null, true);
    }
}
