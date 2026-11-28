<?php

/*
|--------------------------------------------------------------------------
| Validation messages (Arabic)
|--------------------------------------------------------------------------
|
| Arabic is the default interface language, so the messages a user can hit in
| the API are translated here. Keys that are not listed fall back to English
| until the rest of the file is translated.
|
*/

return [

    'accepted' => 'لازم توافق على :attribute.',
    'array' => 'لازم :attribute تكون قائمة.',
    'boolean' => 'لازم :attribute تكون صح أو غلط.',
    'confirmed' => 'تأكيد :attribute مش مطابق.',
    'current_password' => 'كلمة السر الحالية غير صحيحة.',
    'date' => 'لازم :attribute تكون تاريخ صحيح.',
    'digits' => 'لازم :attribute تكون :digits أرقام.',
    'email' => 'لازم :attribute تكون بريد إلكتروني صحيح.',
    'exists' => 'القيمة المختارة في :attribute غير موجودة.',
    'in' => 'القيمة المختارة في :attribute غير صحيحة.',
    'integer' => 'لازم :attribute تكون رقم صحيح.',
    'max' => [
        'array' => 'لازم :attribute تكون :max عنصر أو أقل.',
        'file' => 'لازم حجم :attribute يكون :max كيلوبايت أو أقل.',
        'numeric' => 'لازم :attribute تكون :max أو أقل.',
        'string' => 'لازم :attribute تكون :max حرف أو أقل.',
    ],
    'min' => [
        'array' => 'لازم :attribute تكون :min عنصر على الأقل.',
        'file' => 'لازم حجم :attribute يكون :min كيلوبايت على الأقل.',
        'numeric' => 'لازم :attribute تكون :min على الأقل.',
        'string' => 'لازم :attribute تكون :min حرف على الأقل.',
    ],
    'numeric' => 'لازم :attribute تكون رقم.',
    'present' => 'لازم :attribute تكون موجودة.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => ':attribute مطلوب.',
    'string' => 'لازم :attribute تكون نص.',
    'unique' => ':attribute مستخدم بالفعل.',
    'uploaded' => 'فشل رفع :attribute.',
    'url' => 'لازم :attribute تكون رابط صحيح.',

    'password' => [
        'letters' => 'لازم :attribute تحتوي على حرف واحد على الأقل.',
        'mixed' => 'لازم :attribute تحتوي على حرف كبير وحرف صغير.',
        'numbers' => 'لازم :attribute تحتوي على رقم واحد على الأقل.',
        'symbols' => 'لازم :attribute تحتوي على رمز واحد على الأقل.',
        'uncompromised' => ':attribute ظهرت في تسريب بيانات. اختار واحدة تانية.',
    ],

    'custom' => [],

    'attributes' => [
        'email' => 'البريد الإلكتروني',
        'mobile' => 'رقم الموبايل',
        'password' => 'كلمة السر',
        'current_password' => 'كلمة السر الحالية',
        'area' => 'المنطقة',
        'name' => 'الاسم',
        'code' => 'الكود',
        'identifier' => 'البريد أو رقم الموبايل',
        'terms_version' => 'نسخة الشروط',
        'locale' => 'اللغة',
        'roles' => 'الأدوار',
        'value' => 'القيمة',
        'id_token' => 'توكن جوجل',
    ],

];
