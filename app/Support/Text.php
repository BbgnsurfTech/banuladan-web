<?php

namespace App\Support;

class Text
{
    /** Folds a name so that Ɗan'iya, Dan iya and DANIYA are found the same way, in Latin or Arabic letters. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, ['ɓ' => 'b', 'ɗ' => 'd', 'ƙ' => 'k', 'ƴ' => 'y', "'" => '', '’' => '', '`' => '', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ی' => 'ي', 'ک' => 'ك', 'ة' => 'ه']);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }
}
