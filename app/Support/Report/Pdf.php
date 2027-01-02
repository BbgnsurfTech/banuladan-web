<?php

namespace App\Support\Report;

use App\Support\Analytics;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;

/** The analytics as an A4 report. */
class Pdf
{
    /** An empty A4 document in the fonts and the direction of the reader's language. */
    public static function paper(string $title): Mpdf
    {
        $locale = app()->getLocale();
        $rtl = config("family.locales.$locale.dir") === 'rtl';
        File::ensureDirectoryExists($temp = storage_path('framework/cache/report'));

        $pdf = new Mpdf([
            'format' => 'A4', 'tempDir' => $temp, 'margin_top' => 14, 'margin_bottom' => 18, 'margin_left' => 14, 'margin_right' => 14, 'margin_footer' => 8,
            // The fonts of the site. FamilyAjami is a smaller Harmattan, for the letters of Ajami.
            'fontDir' => [resource_path('fonts')],
            'fontdata' => [
                'notosans' => ['R' => 'NotoSans-Regular.ttf', 'B' => 'NotoSans-Bold.ttf'],
                'familykufi' => ['R' => 'FamilyKufi-Bold.ttf', 'B' => 'FamilyKufi-Bold.ttf'],
                'familyajami' => ['R' => 'FamilyAjami-Regular.ttf', 'B' => 'FamilyAjami-Bold.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => $rtl ? 'familyajami' : 'notosans', 'backupSubsFont' => ['notosans'], 'useSubstitutions' => true,
        ]);
        $pdf->SetDirectionality($rtl ? 'rtl' : 'ltr');
        $pdf->SetTitle($title.' - '.config('family.name'));

        return $pdf;
    }

    public static function make(Analytics $analytics): string
    {
        $pdf = self::paper(__('Analytics'));
        $pdf->WriteHTML(view('report.pdf', [
            'analytics' => $analytics, 'sections' => $analytics->report()['sections'], 'rtl' => $pdf->directionality === 'rtl',
            'date' => now()->timezone(config('family.timezone'))->format('d/m/Y H:i'),
        ])->render());

        return $pdf->Output('', 'S');
    }

    /** Arabic letters inside a page in Latin letters need the font that has them. */
    public static function text(string $text, bool $rtl): string
    {
        $arabic = preg_match('/\p{Arabic}/u', $text);
        if ($rtl) {
            // The invisible sign at the end keeps a closing bracket behind a Latin name.
            return e($text).($arabic ? '' : '&#8206;');
        }

        return $arabic ? '<span style="font-family: familyajami; font-size: 13pt">'.e($text).'</span>' : e($text);
    }

    /** A bar as a picture of plain boxes, with its first part where the text starts. */
    public static function bar(array $values, array $colours, float $share, float $width, float $height, bool $rtl): string
    {
        $sum = array_sum($values);
        $long = max($sum ? 0.6 : 0, $width * $share);
        $boxes = '';
        $x = 0;
        foreach ($values as $n => $value) {
            if ($value) {
                $part = $long * $value / $sum;
                $boxes .= sprintf('<rect x="%.2F" y="0" width="%.2F" height="%.2F" fill="%s"/>', $rtl ? $long - $x - $part : $x, max(0.3, $part - 0.4), $height, Analytics::COLOURS[$colours[$n]]);
                $x += $part;
            }
        }

        return $boxes === '' ? '' : sprintf('<img src="data:image/svg+xml;base64,%s" style="width:%.2Fmm;height:%.2Fmm;vertical-align:middle">', base64_encode(sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$.2Fmm" height="%2$.2Fmm" viewBox="0 0 %1$.2F %2$.2F">%3$s</svg>', $long, $height, $boxes)), $long, $height);
    }
}
