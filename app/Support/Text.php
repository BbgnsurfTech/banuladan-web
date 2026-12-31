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

    /**
     * The known words that sound most like this one, such as Muhammad for Mohammed. Always with the word itself.
     *
     * @param  string[]  $known
     * @return string[]
     */
    public static function near(string $word, array $known): array
    {
        $sound = fn (string $text) => preg_replace('/(.)\1+/', '$1', strtr($text, ['ph' => 'f', 'kh' => 'k', 'gh' => 'g', 'dh' => 'd', 'th' => 't', 'q' => 'k', 'c' => 'k', 'o' => 'u', 'e' => 'i']));
        $near = [];
        if (ctype_alnum($word) && strlen($word) > 2) {
            $own = $sound($word);
            foreach ($known as $other) {
                if (ctype_alnum($other) && ($far = levenshtein($own, $sound($other))) <= (strlen($own) > 6 ? 2 : 1)) {
                    $near[$other] = $far;
                }
            }
            asort($near);
        }

        return array_values(array_unique([$word, ...array_map(strval(...), array_keys(array_slice($near, 0, 6, true)))]));
    }
}
