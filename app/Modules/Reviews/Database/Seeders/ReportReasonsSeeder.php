<?php

namespace App\Modules\Reviews\Database\Seeders;

use App\Modules\Reviews\Models\ReportReason;
use Illuminate\Database\Seeder;

/** The reasons a visitor can pick when reporting an ad. */
class ReportReasonsSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            ['إعلان مضلل أو سعر غير حقيقي', 'Misleading ad or fake price'],
            ['محتوى مخالف أو غير لائق', 'Inappropriate content'],
            ['إعلان مكرر', 'Duplicate ad'],
            ['اشتباه في احتيال', 'Suspected fraud'],
            ['سلعة أو خدمة ممنوعة', 'Prohibited item or service'],
        ];

        foreach ($reasons as $index => [$ar, $en]) {
            $reason = ReportReason::query()->where('position', $index + 1)->first() ?? new ReportReason;

            if (! $reason->exists) {
                $reason->fill(['name' => ['ar' => $ar, 'en' => $en], 'position' => $index + 1, 'is_active' => true])->save();
            }
        }
    }
}
