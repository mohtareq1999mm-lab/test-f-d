<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\FieldType;
use Illuminate\Database\Seeder;

/**
 * The input types an Admin can attach to a category. Adding a type later is one
 * row here: a category references the type, it does not encode it.
 */
class FieldTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['key' => 'short_text', 'name' => ['ar' => 'نص قصير', 'en' => 'Short text'], 'validation_rule' => 'string|max:255'],
            ['key' => 'long_text', 'name' => ['ar' => 'نص طويل', 'en' => 'Long text'], 'validation_rule' => 'string|max:5000'],
            ['key' => 'number', 'name' => ['ar' => 'رقم', 'en' => 'Number'], 'validation_rule' => 'numeric'],
            ['key' => 'single_choice', 'name' => ['ar' => 'اختيار واحد', 'en' => 'Single choice'], 'validation_rule' => 'string', 'has_options' => true],
            ['key' => 'multiple_choice', 'name' => ['ar' => 'اختيار متعدد', 'en' => 'Multiple choice'], 'validation_rule' => 'array', 'has_options' => true],
            ['key' => 'yes_no', 'name' => ['ar' => 'نعم أو لا', 'en' => 'Yes or no'], 'validation_rule' => 'boolean'],
            ['key' => 'date', 'name' => ['ar' => 'تاريخ', 'en' => 'Date'], 'validation_rule' => 'date'],
            ['key' => 'date_range', 'name' => ['ar' => 'فترة زمنية', 'en' => 'Date range'], 'validation_rule' => 'array'],
            ['key' => 'color', 'name' => ['ar' => 'لون', 'en' => 'Color'], 'validation_rule' => 'string|regex:/^#[0-9a-fA-F]{6}$/'],
            ['key' => 'images', 'name' => ['ar' => 'صور', 'en' => 'Images'], 'validation_rule' => 'array', 'is_media' => true],
            ['key' => 'video', 'name' => ['ar' => 'فيديو', 'en' => 'Video'], 'validation_rule' => 'array', 'is_media' => true],
        ];

        foreach ($types as $type) {
            FieldType::updateOrCreate(['key' => $type['key']], $type);
        }
    }
}
