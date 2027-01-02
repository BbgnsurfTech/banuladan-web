<?php

namespace App\Support\Report;

use App\Models\BookOrder;
use App\Models\FundEntry;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Every payment for a family book as an Excel file, for administrators. */
class SalesSheet
{
    public static function make(): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle(mb_substr(__('Book sales'), 0, 31))->setRightToLeft(config('family.locales.'.app()->getLocale().'.dir') === 'rtl');
        // Names and notes are never read as a formula, whatever they start with.
        $write = fn (string $cell, ?string $text) => $sheet->setCellValueExplicit($cell, (string) $text, DataType::TYPE_STRING);

        foreach ([__('Day'), __('Amount'), __('Who'), __('Book'), __('How it was paid'), __('Receipt number'), __('Note'), __('Not counted')] as $n => $title) {
            $write(chr(65 + $n).'1', $title);
            $sheet->getColumnDimension(chr(65 + $n))->setWidth([13, 16, 30, 34, 26, 30, 40, 30][$n]);
        }
        $row = 2;
        $levels = BookOrder::levels();
        foreach (BookOrder::paid()->with(['user', 'person', 'givenBy'])->orderBy('paid_at')->orderBy('id')->get() as $order) {
            $sheet->setCellValue("A$row", Date::PHPToExcel($order->paid_at->timezone(config('family.timezone'))->format('Y-m-d')));
            // What does not count keeps its amount in words, so that a total never adds it.
            $order->counts() ? $sheet->setCellValue("B$row", $order->amount) : $write("B$row", FundEntry::money($order->amount));
            $write("C$row", $order->user?->name ?? __('Someone who left'));
            $write("D$row", $order->title().' ('.($levels[$order->level] ?? $order->level).')');
            $write("E$row", $order->way());
            $write("F$row", $order->reference);
            $write("G$row", $order->note);
            $write("H$row", $order->test ? __('test, no money') : ($order->cancelled_at ? __('Cancelled') : ''));
            $row++;
        }
        $last = max(2, $row - 1);
        $write("A$row", __('Total'));
        $sheet->setCellValue("B$row", "=SUM(B2:B$last)");
        $sheet->getStyle("A2:A$last")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("B2:B$row")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A$row:H$row")->getFont()->setBold(true);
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
