<?php

namespace App\Modules\Placement\Database\Seeders;

use App\Modules\Placement\Models\HomeSection;
use Illuminate\Database\Seeder;

/** The default home page: a banner, the categories, featured ads and a text block. */
class HomeSectionsSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            ['banner', ['ar' => 'بيع واشتري بسهولة', 'en' => 'Buy and sell with ease'], ['ar' => 'آلاف الإعلانات في مكان واحد، انشر إعلانك مجانًا.', 'en' => 'Thousands of ads in one place. Post yours for free.']],
            ['categories', ['ar' => 'تصفح الأقسام', 'en' => 'Browse categories'], null],
            ['ads_slider', ['ar' => 'إعلانات مميزة', 'en' => 'Featured ads'], null],
            ['text_block', ['ar' => 'ليه 4-DEAL؟', 'en' => 'Why 4-DEAL?'], ['ar' => 'منصة عربية بسيطة، التواصل مباشر مع المعلن من غير وسيط.', 'en' => 'A simple Arabic-first marketplace. Talk to the seller directly.']],
        ];

        foreach ($sections as $index => [$type, $title, $body]) {
            if (HomeSection::query()->where('position', $index + 1)->exists()) {
                continue;
            }

            HomeSection::create([
                'type' => $type,
                'position' => $index + 1,
                'is_visible' => true,
                'title' => $title,
                'body' => $body,
            ]);
        }
    }
}
