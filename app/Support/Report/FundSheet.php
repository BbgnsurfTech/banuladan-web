<?php

namespace App\Support\Report;

use App\Models\FundEntry;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** The whole book of the support fund as an Excel file, for those who keep it. */
class FundSheet
{
    public static function make(): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle(mb_substr(__('Support fund'), 0, 31))->setRightToLeft(config('family.locales.'.app()->getLocale().'.dir') === 'rtl');
        // Names and notes are never read as a formula, whatever they start with.
        $write = fn (string $cell, ?string $text) => $sheet->setCellValueExplicit($cell, (string) $text, DataType::TYPE_STRING);

        foreach ([__('Day'), __('Given'), __('Help'), __('Who'), __('What for'), __('Note'), __('Written by'), __('Cancelled')] as $n => $title) {
            $write(chr(65 + $n).'1', $title);
            $sheet->getColumnDimension(chr(65 + $n))->setWidth([13, 16, 16, 34, 28, 40, 26, 40][$n]);
        }
        $row = 2;
        foreach (FundEntry::with('person', 'user')->orderBy('day')->orderBy('id')->get() as $entry) {
            $sheet->setCellValue("A$row", Date::PHPToExcel($entry->day->format('Y-m-d')));
            // A cancelled line keeps its amount in words, so that a total never counts it.
            $column = $entry->isHelp() ? 'C' : 'B';
            $entry->cancelled_at ? $write("$column$row", FundEntry::money($entry->amount)) : $sheet->setCellValue("$column$row", $entry->amount);
            $write("D$row", $entry->who());
            $write("E$row", $entry->purpose?->label());
            $write("F$row", $entry->note);
            $write("G$row", $entry->user?->name);
            $write("H$row", $entry->cancelled_because);
            $row++;
        }
        $last = max(2, $row - 1);
        $write("A$row", __('Total'));
        $sheet->setCellValue("B$row", "=SUM(B2:B$last)")->setCellValue("C$row", "=SUM(C2:C$last)");
        $write('A'.($row + 1), __('Left in the fund'));
        $sheet->setCellValue('B'.($row + 1), "=B$row-C$row");
        $sheet->getStyle("A2:A$last")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle('B2:C'.($row + 1))->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A$row:H".($row + 1))->getFont()->setBold(true);
        $sheet->getStyle('A1:H1')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0A6766']]]);
        $sheet->getStyle("A1:H$row")->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->freezePane('A2');

        ob_start();
        try {
            (new Xlsx($book))->save('php://output');

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $book->disconnectWorksheets();
        }
    }
}
