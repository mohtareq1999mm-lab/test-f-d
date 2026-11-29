<?php

namespace App\Modules\Ads\Support;

use Illuminate\Support\Str;

/**
 * The readable part of an ad's address: the title in its own script, with the
 * spaces turned into dashes. Arabic is kept as Arabic, because a link a buyer
 * can read is the point; the ad number in front of it keeps the address unique.
 */
class AdSlug
{
    public function from(string $title): string
    {
        $slug = Str::lower(trim($title));

        // Everything that is not a letter or a digit becomes a dash, in any
        // script: Arabic letters and Arabic-Indic digits survive.
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $slug) ?? '';

        $slug = trim($slug, '-');

        return Str::limit($slug, 80, '');
    }
}
