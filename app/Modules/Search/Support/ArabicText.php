<?php

namespace App\Modules\Search\Support;

/**
 * The same word written two ways is the same word: أحمد and احمد, مدرسة and
 * مدرسه, علي and على. Both the indexed text and the query go through this, so
 * a visitor finds the ad whatever spelling he used.
 */
class ArabicText
{
    /**
     * Diacritics (tashkeel), the superscript alef, and tatweel.
     */
    private const NOISE = '/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u';

    /**
     * The alef forms all read as a bare alef, alef maqsura as yaa, taa marbuta
     * as haa.
     *
     * @var array<string, string>
     */
    private const LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ي', 'ة' => 'ه',
    ];

    public static function normalize(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $text = preg_replace(self::NOISE, '', $text) ?? $text;
        $text = strtr($text, self::LETTERS);

        // Arabic-Indic digits read as the same number.
        $text = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $text = mb_strtolower($text, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * One line of searchable text out of many pieces.
     *
     * @param  array<int, mixed>  $parts
     */
    public static function join(array $parts): string
    {
        $clean = [];

        foreach ($parts as $part) {
            if (is_array($part)) {
                $part = implode(' ', array_map(fn ($value) => is_scalar($value) ? (string) $value : '', $part));
            }

            if (! is_scalar($part)) {
                continue;
            }

            $normalized = self::normalize((string) $part);

            if ($normalized !== '') {
                $clean[] = $normalized;
            }
        }

        return implode(' ', array_unique($clean));
    }
}
