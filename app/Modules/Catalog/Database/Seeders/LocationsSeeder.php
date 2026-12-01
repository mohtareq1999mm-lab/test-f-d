<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Seeder;

/**
 * The 27 governorates of Egypt, and the main districts of the three biggest
 * cities. Safe to run again: a place is matched by its slug.
 */
class LocationsSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string}> */
    public const GOVERNORATES = [
        'cairo' => ['القاهرة', 'Cairo'],
        'giza' => ['الجيزة', 'Giza'],
        'alexandria' => ['الإسكندرية', 'Alexandria'],
        'qalyubia' => ['القليوبية', 'Qalyubia'],
        'port-said' => ['بورسعيد', 'Port Said'],
        'suez' => ['السويس', 'Suez'],
        'damietta' => ['دمياط', 'Damietta'],
        'dakahlia' => ['الدقهلية', 'Dakahlia'],
        'sharqia' => ['الشرقية', 'Sharqia'],
        'gharbia' => ['الغربية', 'Gharbia'],
        'monufia' => ['المنوفية', 'Monufia'],
        'kafr-el-sheikh' => ['كفر الشيخ', 'Kafr El Sheikh'],
        'beheira' => ['البحيرة', 'Beheira'],
        'ismailia' => ['الإسماعيلية', 'Ismailia'],
        'fayoum' => ['الفيوم', 'Fayoum'],
        'beni-suef' => ['بني سويف', 'Beni Suef'],
        'minya' => ['المنيا', 'Minya'],
        'assiut' => ['أسيوط', 'Assiut'],
        'sohag' => ['سوهاج', 'Sohag'],
        'qena' => ['قنا', 'Qena'],
        'luxor' => ['الأقصر', 'Luxor'],
        'aswan' => ['أسوان', 'Aswan'],
        'red-sea' => ['البحر الأحمر', 'Red Sea'],
        'new-valley' => ['الوادي الجديد', 'New Valley'],
        'matrouh' => ['مطروح', 'Matrouh'],
        'north-sinai' => ['شمال سيناء', 'North Sinai'],
        'south-sinai' => ['جنوب سيناء', 'South Sinai'],
    ];

    /** @var array<string, array<string, array{0: string, 1: string}>> */
    public const DISTRICTS = [
        'cairo' => [
            'nasr-city' => ['مدينة نصر', 'Nasr City'],
            'maadi' => ['المعادي', 'Maadi'],
            'heliopolis' => ['مصر الجديدة', 'Heliopolis'],
            'new-cairo' => ['القاهرة الجديدة', 'New Cairo'],
            'shorouk' => ['الشروق', 'El Shorouk'],
            'zamalek' => ['الزمالك', 'Zamalek'],
        ],
        'giza' => [
            'dokki' => ['الدقي', 'Dokki'],
            'haram' => ['الهرم', 'Haram'],
            'sheikh-zayed' => ['الشيخ زايد', 'Sheikh Zayed'],
            '6th-of-october' => ['السادس من أكتوبر', '6th of October'],
            'mohandessin' => ['المهندسين', 'Mohandessin'],
        ],
        'alexandria' => [
            'smouha' => ['سموحة', 'Smouha'],
            'miami' => ['ميامي', 'Miami'],
            'sidi-gaber' => ['سيدي جابر', 'Sidi Gaber'],
            'montaza' => ['المنتزه', 'Montaza'],
        ],
    ];

    public function run(): void
    {
        $position = 0;

        foreach (self::GOVERNORATES as $slug => [$ar, $en]) {
            $parent = $this->place($slug, $ar, $en, null, ++$position);
            $child = 0;

            foreach (self::DISTRICTS[$slug] ?? [] as $childSlug => [$childAr, $childEn]) {
                $this->place($childSlug, $childAr, $childEn, $parent->getKey(), ++$child);
            }
        }
    }

    private function place(string $slug, string $ar, string $en, ?int $parentId, int $position): Location
    {
        $location = Location::query()->firstOrNew(['slug' => $slug]);

        if (! $location->exists) {
            $location->fill([
                'parent_id' => $parentId,
                'name' => ['ar' => $ar, 'en' => $en],
                'position' => $position,
            ])->save();
        }

        return $location;
    }
}
