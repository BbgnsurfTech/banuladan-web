<?php

namespace App\Support\Report;

use App\Support\Analytics;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** The analytics as an Excel file: one sheet with the charts, one with their numbers. They are Excel's own charts, so they follow when a number is changed. */
class Sheet
{
    public static function make(Analytics $analytics): string
    {
        $rtl = config('family.locales.'.app()->getLocale().'.dir') === 'rtl';
        $book = new Spreadsheet;
        $book->getProperties()->setTitle(__('Analytics'))->setCreator(config('family.name'));
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        // Short names without signs that Excel does not allow in the name of a sheet.
        $report = $book->getActiveSheet()->setTitle(mb_substr(__('Report'), 0, 31))->setRightToLeft($rtl);
        $numbers = $book->createSheet()->setTitle(mb_substr(__('Numbers'), 0, 31))->setRightToLeft($rtl);
        $report->setShowGridlines(false);
        $report->getDefaultColumnDimension()->setWidth(11);
        $numbers->getColumnDimension('A')->setWidth(44);
        foreach (['B', 'C', 'D', 'E'] as $column) {
            $numbers->getColumnDimension($column)->setWidth(18);
        }

        self::text($report, 'A1', config('family.name').': '.__('Analytics'));
        self::text($report, 'A2', implode('. ', $analytics->filters()));
        self::text($report, 'A3', now()->timezone(config('family.timezone'))->format('d/m/Y H:i').'. '.__('For the family only.'));
        $report->getStyle('A1:P3')->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0A6766']], 'font' => ['color' => ['rgb' => 'FFFFFF']]]);
        $report->getStyle('A1')->getFont()->setSize(20)->setBold(true);
        $report->getRowDimension(1)->setRowHeight(32);

        $row = 5;
        $line = 1;
        foreach ($analytics->report()['sections'] as $section) {
            self::text($report, "A$row", $section['title']);
            $report->getStyle("A$row")->getFont()->setSize(16)->setBold(true)->getColor()->setRGB('084F4F');
            $row++;
            if ($section['note']) {
                self::text($report, "A$row", $section['note']);
                $row += 2;
            }
            foreach (array_chunk($section['tiles'], 4) as $four) {
                foreach ($four as $n => [$text, $value]) {
                    [$first, $last] = [chr(65 + 4 * $n), chr(68 + 4 * $n)];
                    $report->mergeCells("$first$row:$last$row")->mergeCells("$first".($row + 1).":$last".($row + 1));
                    // Numbers stay numbers, so that they can be used in a formula.
                    $plain = str_replace(',', '', $value);
                    is_numeric($plain) ? $report->setCellValue("$first$row", (float) $plain) : self::text($report, "$first$row", $value);
                    self::text($report, $first.($row + 1), $text);
                    $report->getStyle("$first$row:$last".($row + 1))->applyFromArray(['fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E3F1EF']], 'alignment' => ['horizontal' => $rtl ? 'right' : 'left', 'vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true], 'borders' => ['right' => ['borderStyle' => 'thick', 'color' => ['rgb' => 'FFFFFF']]]]);
                    $report->getStyle("$first$row")->applyFromArray(['font' => ['size' => 18, 'bold' => true], 'numberFormat' => ['formatCode' => str_contains($value, '.') ? '#,##0.0' : '#,##0']]);
                }
                $report->getRowDimension($row)->setRowHeight(26);
                $report->getRowDimension($row + 1)->setRowHeight(32);
                $row += 3;
            }

            $side = 0;
            $deep = 0;
            foreach ($section['charts'] as $chart) {
                $wide = $chart['wide'] ?? false;
                if ($side && $wide) {
                    $row += $deep + 1;
                    $side = $deep = 0;
                }
                $from = self::table($numbers, $line, $chart);
                $high = max(15, min(40, (int) ceil(count($chart['rows']) * 1.3) + 5));
                $drawn = self::chart($chart, $numbers->getTitle(), $from, 'chart'.$line, $rtl);
                $drawn->setTopLeftPosition(($side ? 'I' : 'A').$row);
                $drawn->setBottomRightPosition(($side || $wide ? 'Q' : 'I').($row + $high), -6, -6);
                $report->addChart($drawn);
                $line = $from + count($chart['rows']) + 2;
                $deep = max($deep, $high);
                if ($side || $wide) {
                    $row += $deep + 1;
                    $side = $deep = 0;
                } else {
                    $side = 1;
                }
            }
            $row += ($side ? $deep : 0) + 2;
        }
        foreach ([$report, $numbers] as $sheet) {
            $sheet->getPageSetup()->setOrientation('portrait')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
        }
        $report->getPageSetup()->setPrintArea("A1:P$row");
        $book->setActiveSheetIndex(0);

        ob_start();
        try {
            (new Xlsx($book))->setIncludeCharts(true)->save('php://output');

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $book->disconnectWorksheets();
        }
    }

    /** Never read as a formula, whatever a name starts with. */
    private static function text(Worksheet $sheet, string $cell, string $text): void
    {
        $sheet->setCellValueExplicit($cell, $text, DataType::TYPE_STRING);
    }

    /** Writes the numbers of one chart and gives back the first row of them. */
    private static function table(Worksheet $sheet, int $line, array $chart): int
    {
        self::text($sheet, "A$line", $chart['title']);
        $sheet->getStyle("A$line")->getFont()->setBold(true)->setSize(13);
        $head = $line + 1;
        self::text($sheet, "A$head", $chart['axis'] ?? '');
        $labels = $chart['kind'] === 'parts' ? [__('Names')] : array_column($chart['series'], 'label');
        if ($chart['kind'] === 'share') {
            $labels[] = __('Names');
        }
        foreach ($labels as $n => $label) {
            self::text($sheet, chr(66 + $n).$head, $label);
        }
        $sheet->getStyle("A$head:".chr(65 + count($labels)).$head)->applyFromArray(['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E3F1EF']]]);
        foreach ($chart['rows'] as $at => $row) {
            $r = $head + 1 + $at;
            self::text($sheet, "A$r", (string) $row['label']);
            foreach ([...$row['values'], ...(isset($row['count']) ? [$row['count']] : [])] as $n => $value) {
                $sheet->setCellValue(chr(66 + $n).$r, $value);
            }
        }

        return $head + 1;
    }

    private static function chart(array $chart, string $sheet, int $from, string $id, bool $rtl): Chart
    {
        $sheet = "'".str_replace("'", "''", $sheet)."'";
        $count = count($chart['rows']);
        $to = $from + $count - 1;
        $head = $from - 1;
        $parts = $chart['kind'] === 'parts';
        $flat = in_array($chart['kind'], ['bars', 'stack', 'share'], true);

        $names = $values = [];
        foreach ($parts ? [$chart['series'][0]] : $chart['series'] as $n => $one) {
            $column = chr(66 + $n);
            $names[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "$sheet!\$$column\$$head", null, 1);
            $value = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "$sheet!\$$column\$$from:\$$column\$$to", null, $count);
            $colour = fn (string $name) => ltrim(Analytics::COLOURS[$name], '#');
            $values[] = $value->setFillColor($parts ? array_map(fn ($part) => $colour($part['colour']), $chart['series']) : $colour($one['colour']));
        }
        $series = new DataSeries($parts ? DataSeries::TYPE_DONUTCHART : DataSeries::TYPE_BARCHART, $parts ? null : ($chart['kind'] === 'stack' ? DataSeries::GROUPING_STACKED : DataSeries::GROUPING_CLUSTERED), range(0, count($values) - 1), $names,
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "$sheet!\$A\$$from:\$A\$$to", null, $count)], $values, $flat ? DataSeries::DIRECTION_BAR : DataSeries::DIRECTION_COL);
        $layout = new Layout;
        if ($parts) {
            $layout->setShowPercent(true);
        } elseif ($chart['kind'] !== 'stack') {
            $layout->setShowVal(true);
        }

        $category = new Axis;
        $value = new Axis;
        if ($flat) {
            // Excel draws the first row at the bottom. This turns it round, so the order is that of the page.
            $category->setAxisOrientation(Axis::ORIENTATION_REVERSED);
        }
        if ($rtl && $flat) {
            $value->setAxisOrientation(Axis::ORIENTATION_REVERSED);
        }
        if ($chart['kind'] !== 'stack') {
            // Every bar has its number, so the numbers along the side would only repeat them.
            $value->setAxisOption('hidden', '1');
        }
        if ($chart['kind'] === 'share') {
            $value->setAxisOptionsProperties(Axis::AXIS_LABELS_NEXT_TO, minimum: 0, maximum: 100, axisOrientation: $rtl ? Axis::ORIENTATION_REVERSED : null, hidden: '1');
        }

        return new Chart($id, new Title($chart['title']), count($chart['series']) > 1 ? new Legend(Legend::POSITION_BOTTOM) : null, new PlotArea($layout, [$series]), xAxis: $category, yAxis: $value,
            xAxisLabel: isset($chart['axis']) ? new Title($chart['axis']) : null);
    }
}
