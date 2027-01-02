<?php

namespace App\Support\Report;

use App\Support\Pictures;

/** The pictures of the family book, drawn as plain shapes. All measures are in millimetres. */
class BookArt
{
    /** Leaves and bars, from the generation of the children on. Later generations keep the last colour. */
    public const GENERATIONS = ['#084f4f', '#1a7f79', '#63b08c', '#b5bf56', '#e3ac3f', '#d98a5f', '#c05a33', '#8b3a4a'];

    private const TEAL = '#0a6766';

    private const DEEP = '#084f4f';

    private const CLAY = '#d98a5f';

    public static function colour(int $generation): string
    {
        return self::GENERATIONS[min(max($generation, 1), count(self::GENERATIONS)) - 1];
    }

    public static function image(string $shapes, float $width, float $height, string $style = ''): string
    {
        return sprintf('<img src="data:image/svg+xml;base64,%s" style="width:%.2Fmm;height:%.2Fmm;%s">',
            base64_encode(sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$.2Fmm" height="%2$.2Fmm" viewBox="0 0 %1$.2F %2$.2F">%3$s</svg>', $width, $height, $shapes)), $width, $height, $style);
    }

    private static function box(float $x, float $y, float $width, float $height, string $colour): string
    {
        return sprintf('<rect x="%.2F" y="%.2F" width="%.2F" height="%.2F" fill="%s"/>', $x, $y, $width, $height, $colour);
    }

    /** The relief of the site: rows of pointed arches, as on the walls of old Hausa houses. */
    public static function relief(float $y, float $width, float $height, string $ground = self::CLAY): string
    {
        $step = $width / round($width / $height);
        $lines = '';
        for ($x = 0; $x < $width - 0.1; $x += $step) {
            $at = fn (float $share, float $down) => sprintf('%.2F %.2F', $x + $share * $step, $y + $down * $height);
            $lines .= "M{$at(.07, .94)}L{$at(.5, .17)}L{$at(.93, .94)}M{$at(.28, .94)}L{$at(.5, .57)}L{$at(.72, .94)}";
        }

        return self::box(0, $y, $width, $height, $ground).sprintf('<path d="%s" fill="none" stroke="#ffffff" stroke-width="%.2F"/>', $lines, $height * .065);
    }

    /** A doorway with the points of a palace wall above it. */
    public static function cover(): string
    {
        $wall = '';
        foreach (range(0, 6) as $n) {
            $x = 15 + $n * 30;
            $wall .= sprintf('M%1$.1F 62C%2$.1F 52 %3$.1F 46 %4$.1F 34C%5$.1F 46 %6$.1F 52 %7$.1F 62z', $x - 9, $x - 8, $x - 3, $x, $x + 3, $x + 8, $x + 9);
        }
        $arch = fn (float $by) => sprintf('M%.1F 262V%.1FC%.1F 92 84 76 105 %.1FC126 76 %.1F 92 %.1F %.1FV262z', 32 - $by, 138, 32 - $by, 64 - $by, 178 + $by, 178 + $by, 138);
        $dots = '';
        foreach (range(0, 20) as $n) {
            $dots .= sprintf('<circle cx="%.1F" cy="268" r="0.9" fill="%s"/>', 5 + $n * 10, self::CLAY);
        }

        return self::box(0, 0, 210, 297, self::DEEP)
            .sprintf('<path d="%s" fill="#0d6260"/>', $wall).self::box(0, 61.8, 210, 212, '#0d6260')
            .sprintf('<path d="%s" fill="%s"/><path d="%s" fill="#ffffff"/><path d="%s" fill="%s"/>', $arch(4), self::CLAY, $arch(2.4), $arch(1.2), self::DEEP)
            .$dots.self::relief(273, 210, 15).self::box(0, 288, 210, 9, self::DEEP);
    }

    public static function back(): string
    {
        $rows = '';
        for ($y = 0; $y < 297; $y += 14.85) {
            $rows .= self::relief($y, 210, 14.85, (int) round($y / 14.85) % 2 ? self::DEEP : self::TEAL);
        }

        return $rows;
    }

    /** The head of a part of the book. */
    public static function band(): string
    {
        return self::box(0, 0, 210, 32, self::DEEP).self::relief(32, 210, 7);
    }

    /**
     * The tree of a house: one limb for each child, and one leaf for each person.
     *
     * @param  list<array<int, int>>  $limbs  for each child, how many people there are in each generation
     * @return array{shapes: string, places: list<array{x: float, top: float, bottom: float}>} "places" is where the crown of each child stands
     */
    public static function tree(array $limbs, bool $mirror): array
    {
        [$left, $right, $top, $bottom] = [14, 196, 50, 204];
        $counts = array_map(array_sum(...), $limbs);
        $many = count($limbs);
        $wide = $many > 18 ? 9.5 : 12.5; // room for a name on both sides of the middle
        $space = min(11, sqrt(0.5 * ($right - $left) * ($bottom - $top) / max(1, array_sum($counts))));

        for ($try = 0; $try < 16; $try++, $space *= .92) {
            $radius = array_map(fn (int $count) => $space * sqrt($count / M_PI) + $space * .45, $counts);
            $round = array_map(fn (float $r) => max($wide, $r + 5), $radius);
            [$spots, $clash] = self::pack($round, $left, $right, $top, $bottom);
            if ($clash < 1.2) {
                break;
            }
        }

        $wood = '';
        $fork = [105, 212];
        foreach ($spots as $n => [$x, $y]) {
            $thick = 1 + 5.5 * sqrt($counts[$n] / max($counts));
            $side = ($x - 105) * .35;
            $at = fn (float $by) => sprintf('%.1F %.1F', $fork[0] + $by, $fork[1] + 6);
            $wood .= sprintf('<path d="M%sC%.1F %.1F %.1F %.1F %.1F %.1FC%.1F %.1F %.1F %.1F %sz" fill="#8a5a3c"/>',
                $at(-$thick), 105 + $side - $thick * .6, $fork[1] - 30, $x - $side * .25 - $thick * .3, $y + 26, $x, $y,
                $x - $side * .25 + $thick * .3, $y + 26, 105 + $side + $thick * .6, $fork[1] - 30, $at($thick));
        }
        $trunk = '<path d="M97 211C99 232 95 244 82 252C95 250 100 249 105 252C110 249 115 250 128 252C115 244 111 232 113 211z" fill="#8a5a3c"/>';
        $ground = '<path d="M0 253C50 246 160 246 210 253V297H0z" fill="#e3f1ef"/>';

        $leaves = [];
        $long = min(12, $space * 1.12);
        foreach ($spots as $n => [$x, $y]) {
            $place = 0;
            foreach ($limbs[$n] as $generation => $people) {
                for ($i = 0; $i < $people; $i++, $place++) {
                    $turn = $place * 2.39996323;
                    $out = $space * sqrt(($place + .3) / M_PI);
                    $lean = $turn + .5;
                    [$fx, $fy] = [$x + $out * cos($turn) - $long * .5 * cos($lean), $y + $out * sin($turn) - $long * .5 * sin($lean)];
                    $point = fn (float $along, float $aside) => sprintf('%.1F %.1F', $fx + $long * ($along * cos($lean) - $aside * sin($lean)), $fy + $long * ($along * sin($lean) + $aside * cos($lean)));
                    $leaves[self::colour($generation)][] = 'M'.$point(0, 0).'C'.$point(.3, .36).' '.$point(.72, .3).' '.$point(1, 0).'C'.$point(.72, -.3).' '.$point(.3, -.36).' '.$point(0, 0).'z';
                }
            }
        }
        $crown = '';
        foreach ($leaves as $colour => $paths) {
            foreach (array_chunk($paths, 300) as $some) {
                $crown .= '<path d="'.implode('', $some)."\" fill=\"$colour\"/>";
            }
        }
        $shapes = $ground.$wood.$trunk.$crown;

        return [
            'shapes' => $mirror ? '<g transform="matrix(-1 0 0 1 210 0)">'.$shapes.'</g>' : $shapes,
            'places' => array_map(fn (array $spot, float $r) => ['x' => $mirror ? 210 - $spot[0] : $spot[0], 'top' => $spot[1] - $r, 'bottom' => $spot[1] + $r], $spots, $radius),
        ];
    }

    public static function leaf(int $generation): string
    {
        return self::image('<path d="M0 3C0.9 1.2 2.4 0 4.2 0C4.2 1.8 3 3.2 0 3z" fill="'.self::colour($generation).'"/>', 4.2, 3.2);
    }

    /** Moves round crowns apart until they fit beside each other. @return array{list<array{float, float}>, float} their middles, and how much they still overlap */
    private static function pack(array $round, float $left, float $right, float $top, float $bottom): array
    {
        $many = count($round);
        $spots = [];
        foreach (array_keys($round) as $n) {
            $turn = M_PI * ($many === 1 ? .5 : 1.06 - 1.12 * $n / ($many - 1));
            $far = $many > 7 && $n % 2 ? .5 : 1;
            $spots[] = [105 + 74 * $far * cos($turn), 158 - 84 * $far * sin($turn)];
        }
        for ($round_no = 0; $round_no < 400; $round_no++) {
            $clash = 0.0;
            for ($a = 0; $a < $many; $a++) {
                for ($b = $a + 1; $b < $many; $b++) {
                    [$dx, $dy] = [$spots[$b][0] - $spots[$a][0], $spots[$b][1] - $spots[$a][1]];
                    $apart = max(.01, hypot($dx, $dy));
                    $over = $round[$a] + $round[$b] - $apart;
                    if ($over > 0) {
                        $clash = max($clash, $over);
                        $spots[$a] = [$spots[$a][0] - $dx / $apart * $over / 2, $spots[$a][1] - $dy / $apart * $over / 2];
                        $spots[$b] = [$spots[$b][0] + $dx / $apart * $over / 2, $spots[$b][1] + $dy / $apart * $over / 2];
                    }
                }
            }
            foreach ($spots as $n => [$x, $y]) {
                // Nobody hangs over the trunk.
                $floor = abs($x - 105) < $round[$n] + 8 ? $bottom - 16 : $bottom;
                $spots[$n] = [min(max($x, $left + $round[$n] - 3), $right - $round[$n] + 3), min(max($y, $top + $round[$n]), $floor - $round[$n])];
            }
            if ($clash < .3) {
                break;
            }
        }

        return [$spots, $clash];
    }

    /** @param list<array{int, string}> $parts how many, and in which colour */
    public static function ring(array $parts, float $size): string
    {
        $sum = max(1, array_sum(array_column($parts, 0)));
        $middle = $size / 2;
        $shapes = '';
        $from = -M_PI / 2;
        foreach ($parts as [$count, $colour]) {
            if (! $count) {
                continue;
            }
            // A whole circle has no corner to start from, so it is drawn a little short of it.
            $to = $from + 2 * M_PI * min(.9999, $count / $sum);
            $point = fn (float $turn, float $far) => sprintf('%.3F %.3F', $middle + $far * cos($turn), $middle + $far * sin($turn));
            $steps = max(2, (int) ceil(($to - $from) / .09));
            $path = [];
            foreach ([[$middle, 0, 1], [$middle * .6, 1, -1]] as [$far, $start, $way]) {
                for ($i = 0; $i <= $steps; $i++) {
                    $path[] = $point($from + ($to - $from) * ($start + $way * $i / $steps), $far);
                }
            }
            $shapes .= '<path d="M'.implode('L', $path)."z\" fill=\"$colour\" stroke=\"#ffffff\" stroke-width=\"0.5\"/>";
            $from = $to;
        }

        return self::image($shapes, $size, $size);
    }

    /** One column for each number of children. @param list<int> $values */
    public static function columns(array $values, float $width, float $height, bool $mirror): string
    {
        $step = $width / max(1, count($values));
        $shapes = '';
        foreach (array_values($mirror ? array_reverse($values) : $values) as $n => $value) {
            $high = $value ? max(.5, $height * $value / max($values)) : 0;
            $shapes .= $high ? self::box($n * $step + $step * .14, $height - $high, $step * .72, $high, '#1a7f79') : '';
        }

        return self::image($shapes.self::box(0, $height, $width, .3, '#9db5b3'), $width, $height + .3);
    }

    /** A picture of a member cut out as a circle on white, ready for a page. */
    public static function face(string $name): ?string
    {
        $photo = @imagecreatefromjpeg(Pictures::path($name));
        if (! $photo) {
            return null;
        }
        $size = 300;
        $face = imagecreatetruecolor($size, $size);
        imagecopyresampled($face, $photo, 0, 0, 0, 0, $size, $size, imagesx($photo), imagesy($photo));
        $clay = imagecolorallocate($face, 217, 138, 95);
        $white = imagecolorallocate($face, 255, 255, 255);
        $middle = ($size - 1) / 2;
        for ($y = 0; $y < $size; $y++) {
            $half = fn (float $far) => abs($y - $middle) < $far ? sqrt($far ** 2 - ($y - $middle) ** 2) : 0;
            foreach (array_filter([[$half($middle), $white, 0], $half($middle) > 1 ? [$half($middle - 9), $clay, $half($middle)] : null]) as [$inner, $colour, $outer]) {
                [$a, $b] = $outer ? [(int) ($middle - $outer), (int) ($middle + $outer)] : [0, $size - 1];
                imageline($face, $a, $y, max($a, (int) ($middle - $inner)), $y, $colour);
                imageline($face, min($b, (int) ceil($middle + $inner)), $y, $b, $y, $colour);
            }
        }
        ob_start();
        imagejpeg($face, null, 88);

        return 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
    }
}
