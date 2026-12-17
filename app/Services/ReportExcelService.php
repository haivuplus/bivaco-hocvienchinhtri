<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExcelService
{
    private const MONEY_FORMAT = '#,##0';

    private const QTY_FORMAT = '#,##0.###';

    /**
     * Build and stream a genuine OOXML (.xlsx) workbook for the active statutory report tab.
     *
     * @param  array<string, mixed>  $report
     */
    public function download(array $report): StreamedResponse
    {
        $spreadsheet = $this->buildWorkbook($report);

        $prefix = match ($report['active_tab']) {
            'so_kho' => 'so-kho',
            'the_kho' => 'the-kho-s12-dn',
            'tong_hop' => 'tong-hop-tri-gia-luan-chuyen',
            default => 'bao-cao-luan-chuyen-bieu-09',
        };
        $filename = "{$prefix}-{$report['from_date']}-to-{$report['to_date']}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Build a PhpSpreadsheet workbook matching the selected statutory report tab.
     *
     * @param  array<string, mixed>  $report
     */
    public function buildWorkbook(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(11);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        match ($report['active_tab']) {
            'so_kho' => $this->populateSoKhoSheet($sheet, $report),
            'the_kho' => $this->populateTheKhoSheet($sheet, $report),
            'tong_hop' => $this->populateTongHopSheet($sheet, $report),
            default => $this->populateBieu09Sheet($sheet, $report),
        };

        return $spreadsheet;
    }

    /**
     * Tab 1: Bao cao luan chuyen vat tu hang hoa (Bieu 09).
     *
     * @param  array<string, mixed>  $report
     */
    protected function populateBieu09Sheet(Worksheet $sheet, array $report): void
    {
        $sheet->setTitle('Bieu 09');
        $bieu09 = $report['bieu09'];
        $period = $report['period'];

        $sheet->mergeCells('A1:C1')->setCellValue('A1', __('POLITICAL ACADEMY'));
        $sheet->mergeCells('K1:M1')->setCellValue('K1', __('Form No: 09'));
        $sheet->mergeCells('A2:C2')->setCellValue('A2', $bieu09['header_subunit']);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $sheet->getStyle('K1')->getFont()->setItalic(true);
        $sheet->getStyle('K1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $this->writeCenteredTitles($sheet, 'A', 'M', 4, [
            ['text' => __('MATERIAL AND GOODS TURNOVER REPORT'), 'bold' => true, 'size' => 14],
            ['text' => $period['period_upper'], 'bold' => true, 'size' => 12],
            ['text' => __('Unit of currency: VND'), 'italic' => true, 'size' => 11],
        ]);

        $sheet->mergeCells('A8:A9')->setCellValue('A8', __('STT'));
        $sheet->mergeCells('B8:B9')->setCellValue('B8', __('Warehouse Name'));
        $sheet->mergeCells('C8:C9')->setCellValue('C8', __('Opening Inventory'));
        $sheet->mergeCells('D8:G8')->setCellValue('D8', __('Receipts in :period', ['period' => $period['period_lower']]));
        $sheet->setCellValue('D9', __('Allocated by superior'));
        $sheet->setCellValue('E9', __('Self-purchased'));
        $sheet->setCellValue('F9', __('Other'));
        $sheet->setCellValue('G9', __('Subtotal'));
        $sheet->mergeCells('H8:L8')->setCellValue('H8', __('Issues in :period', ['period' => $period['period_lower']]));
        $sheet->setCellValue('H9', __('Internal usage'));
        $sheet->setCellValue('I9', __('Issued to unit'));
        $sheet->setCellValue('J9', __('Liquidation, sale'));
        $sheet->setCellValue('K9', __('Other'));
        $sheet->setCellValue('L9', __('Total Issued'));
        $sheet->mergeCells('M8:M9')->setCellValue('M8', __('Closing Inventory'));

        $this->styleHeaderRange($sheet, 'A8:M9');
        $sheet->getRowDimension(8)->setRowHeight(22);
        $sheet->getRowDimension(9)->setRowHeight(26);

        $rowIdx = 10;
        foreach ($bieu09['rows'] as $row) {
            $sheet->setCellValue("A{$rowIdx}", $row['stt']);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue("B{$rowIdx}", $row['unit_name']);
            $this->writeTurnoverNumericRow($sheet, $rowIdx, 3, $row, false);
            $rowIdx++;
        }

        if ($bieu09['rows']->isNotEmpty()) {
            $sheet->setCellValue("B{$rowIdx}", __('Total'));
            $this->writeTurnoverNumericRow($sheet, $rowIdx, 3, $bieu09['totals'], true);
            $this->styleHighlightRow($sheet, "A{$rowIdx}:M{$rowIdx}", true);
            $lastTableRow = $rowIdx;
        } else {
            $lastTableRow = max(10, $rowIdx - 1);
        }

        $this->styleDataGrid($sheet, "A8:M{$lastTableRow}");
        $this->writeThreeSignatures($sheet, $lastTableRow + 2, ['B', 'C'], ['F', 'I'], ['K', 'M'], $period['end_date_sentence'], __('REPORT PREPARER'));
        $this->setColumnWidths($sheet, [
            'A' => 6,
            'B' => 28,
            'C' => 15,
            'D' => 15,
            'E' => 15,
            'F' => 12,
            'G' => 15,
            'H' => 15,
            'I' => 15,
            'J' => 16,
            'K' => 12,
            'L' => 15,
            'M' => 16,
        ]);
    }

    /**
     * Tab 2: So kho (warehouse item-level ledger).
     *
     * @param  array<string, mixed>  $report
     */
    protected function populateSoKhoSheet(Worksheet $sheet, array $report): void
    {
        $sheet->setTitle('So kho');
        $soKho = $report['so_kho'];
        $period = $report['period'];
        $unit = $report['selected_unit'];

        $sheet->mergeCells('A1:D1')->setCellValue('A1', __('POLITICAL ACADEMY'));
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $nextOrgRow = 2;
        if ($unit?->department) {
            $sheet->mergeCells("A{$nextOrgRow}:D{$nextOrgRow}")
                ->setCellValue("A{$nextOrgRow}", mb_strtoupper($unit->department->name, 'UTF-8'));
            $sheet->getStyle("A{$nextOrgRow}")->getFont()->setBold(true);
            $nextOrgRow++;
        }
        $sheet->mergeCells("A{$nextOrgRow}:D{$nextOrgRow}")
            ->setCellValue("A{$nextOrgRow}", __('Warehouse').': '.($unit?->name ?? '—'));

        $titleStart = $nextOrgRow + 1;
        $this->writeCenteredTitles($sheet, 'A', 'L', $titleStart, [
            ['text' => __('WAREHOUSE LEDGER'), 'bold' => true, 'size' => 14],
            ['text' => $period['period_upper'], 'bold' => true, 'size' => 12],
            ['text' => __('Unit of currency: VND'), 'italic' => true, 'size' => 11],
        ]);

        $h1 = $titleStart + 4;
        $h2 = $h1 + 1;

        $sheet->mergeCells("A{$h1}:A{$h2}")->setCellValue("A{$h1}", __('STT'));
        $sheet->mergeCells("B{$h1}:B{$h2}")->setCellValue("B{$h1}", __('Material / Goods Name'));
        $sheet->mergeCells("C{$h1}:C{$h2}")->setCellValue("C{$h1}", __('UOM'));
        $sheet->mergeCells("D{$h1}:D{$h2}")->setCellValue("D{$h1}", __('Unit Price'));
        $sheet->mergeCells("E{$h1}:F{$h1}")->setCellValue("E{$h1}", __('Opening Inventory'));
        $sheet->setCellValue("E{$h2}", __('Quantity'))->setCellValue("F{$h2}", __('Amount'));
        $sheet->mergeCells("G{$h1}:H{$h1}")->setCellValue("G{$h1}", __('Receipts in :period', ['period' => $period['period_lower']]));
        $sheet->setCellValue("G{$h2}", __('Quantity'))->setCellValue("H{$h2}", __('Amount'));
        $sheet->mergeCells("I{$h1}:J{$h1}")->setCellValue("I{$h1}", __('Issues in :period', ['period' => $period['period_lower']]));
        $sheet->setCellValue("I{$h2}", __('Quantity'))->setCellValue("J{$h2}", __('Amount'));
        $sheet->mergeCells("K{$h1}:L{$h1}")->setCellValue("K{$h1}", __('Closing Inventory'));
        $sheet->setCellValue("K{$h2}", __('Quantity'))->setCellValue("L{$h2}", __('Amount'));

        $this->styleHeaderRange($sheet, "A{$h1}:L{$h2}");
        $sheet->getRowDimension($h1)->setRowHeight(22);
        $sheet->getRowDimension($h2)->setRowHeight(22);

        $rowIdx = $h2 + 1;
        foreach ($soKho['rows'] as $row) {
            $sheet->setCellValue("A{$rowIdx}", $row['stt']);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue("B{$rowIdx}", $row['item_name']);
            $sheet->setCellValue("C{$rowIdx}", $row['unit_of_measure']);
            $sheet->getStyle("C{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if (abs((float) $row['unit_price']) >= 0.01) {
                $this->setMoneyCell($sheet, "D{$rowIdx}", (float) $row['unit_price']);
            }

            $pairs = [
                ['qty' => (float) $row['opening_qty'], 'val' => (float) $row['opening_value'], 'qCol' => 'E', 'vCol' => 'F'],
                ['qty' => (float) $row['in_qty'], 'val' => (float) $row['in_value'], 'qCol' => 'G', 'vCol' => 'H'],
                ['qty' => (float) $row['out_qty'], 'val' => (float) $row['out_value'], 'qCol' => 'I', 'vCol' => 'J'],
                ['qty' => (float) $row['closing_qty'], 'val' => (float) $row['closing_value'], 'qCol' => 'K', 'vCol' => 'L'],
            ];

            foreach ($pairs as $pair) {
                if (abs($pair['qty']) >= 0.0005 || abs($pair['val']) >= 0.01) {
                    $this->setQtyCell($sheet, "{$pair['qCol']}{$rowIdx}", $pair['qty']);
                    $this->setMoneyCell($sheet, "{$pair['vCol']}{$rowIdx}", $pair['val']);
                }
            }

            $rowIdx++;
        }

        if ($soKho['rows']->isNotEmpty()) {
            $totals = $soKho['totals'];
            $sheet->setCellValue("B{$rowIdx}", __('Subtotal'));
            $this->setMoneyCell($sheet, "F{$rowIdx}", (float) $totals['opening_value']);
            $this->setMoneyCell($sheet, "H{$rowIdx}", (float) $totals['in_value']);
            $this->setMoneyCell($sheet, "J{$rowIdx}", (float) $totals['out_value']);
            $this->setMoneyCell($sheet, "L{$rowIdx}", (float) $totals['closing_value']);
            $this->styleHighlightRow($sheet, "A{$rowIdx}:L{$rowIdx}", true);
            $lastTableRow = $rowIdx;
        } else {
            $lastTableRow = $h2;
        }

        $this->styleDataGrid($sheet, "A{$h1}:L{$lastTableRow}");

        $wordsRow = $lastTableRow + 2;
        $sheet->mergeCells("A{$wordsRow}:L{$wordsRow}")
            ->setCellValue("A{$wordsRow}", __('Closing inventory value (in words)').': '.$soKho['closing_words'].'./.');
        $sheet->getStyle("A{$wordsRow}")->getFont()->setItalic(true);

        $this->writeThreeSignatures($sheet, $wordsRow + 2, ['A', 'C'], ['E', 'H'], ['J', 'L'], $period['end_date_sentence'], __('REPORT PREPARER'));
        $this->setColumnWidths($sheet, [
            'A' => 6,
            'B' => 28,
            'C' => 9,
            'D' => 13,
            'E' => 12,
            'F' => 15,
            'G' => 12,
            'H' => 15,
            'I' => 12,
            'J' => 15,
            'K' => 12,
            'L' => 15,
        ]);
    }

    /**
     * Tab 3: The kho (Mau so S12-DN).
     *
     * @param  array<string, mixed>  $report
     */
    protected function populateTheKhoSheet(Worksheet $sheet, array $report): void
    {
        $sheet->setTitle('The kho S12-DN');
        $theKho = $report['the_kho'];
        $period = $report['period'];
        $unit = $report['selected_unit'];
        $item = $report['selected_item'];

        $sheet->mergeCells('A1:E1')->setCellValue('A1', __('Unit').': '.__('POLITICAL ACADEMY').' – '.($unit?->name ?? '—'));
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->mergeCells('A2:E2')->setCellValue('A2', __('Address').': ..................');

        $sheet->mergeCells('F1:J1')->setCellValue('F1', __('Form S12-DN'));
        $sheet->getStyle('F1')->getFont()->setBold(true);
        $sheet->getStyle('F1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->mergeCells('F2:J2')->setCellValue('F2', __('(Issued under Circular 99/2025/TT-BTC dated October 27, 2025 of the Ministry of Finance)'));
        $sheet->getStyle('F2')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('F2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setWrapText(true);
        $sheet->getRowDimension(2)->setRowHeight(26);

        $this->writeCenteredTitles($sheet, 'A', 'J', 4, [
            ['text' => __('STOCK CARD'), 'bold' => true, 'size' => 14],
            ['text' => __('Card date').': '.now()->format('d/m/Y').'   '.__('Sheet No.').': 01', 'bold' => false, 'size' => 11],
        ]);

        $sheet->mergeCells('A7:J7')->setCellValue('A7', '- '.__('Material name, brand, specification').': '.($item?->name ?? '—'));
        $sheet->mergeCells('A8:J8')->setCellValue('A8', '- '.__('Unit of measure').': '.($item?->unit_of_measure ?? '—'));
        $sheet->mergeCells('A9:J9')->setCellValue('A9', '- '.__('Item code').': '.($item?->code ?? '—'));

        $h1 = 11;
        $h2 = 12;
        $h3 = 13;

        $sheet->mergeCells("A{$h1}:A{$h2}")->setCellValue("A{$h1}", __('Ordinal No.'));
        $sheet->mergeCells("B{$h1}:B{$h2}")->setCellValue("B{$h1}", __('Day, month'));
        $sheet->mergeCells("C{$h1}:D{$h1}")->setCellValue("C{$h1}", __('Document No.'));
        $sheet->setCellValue("C{$h2}", __('Receipt'))->setCellValue("D{$h2}", __('Issue'));
        $sheet->mergeCells("E{$h1}:E{$h2}")->setCellValue("E{$h1}", __('Voucher Description'));
        $sheet->mergeCells("F{$h1}:F{$h2}")->setCellValue("F{$h1}", __('In / Out Date'));
        $sheet->mergeCells("G{$h1}:I{$h1}")->setCellValue("G{$h1}", __('Quantity'));
        $sheet->setCellValue("G{$h2}", __('Receipt'))->setCellValue("H{$h2}", __('Issue'))->setCellValue("I{$h2}", __('Balance'));
        $sheet->mergeCells("J{$h1}:J{$h2}")->setCellValue("J{$h1}", __('Accountant signature'));

        $letters = ['A', 'B', 'C', 'D', 'E', 'F', '1', '2', '3', 'G'];
        foreach ($letters as $idx => $letter) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit("{$colLetter}{$h3}", $letter, DataType::TYPE_STRING);
        }

        $this->styleHeaderRange($sheet, "A{$h1}:J{$h3}");
        $sheet->getRowDimension($h1)->setRowHeight(22);
        $sheet->getRowDimension($h2)->setRowHeight(22);

        $rowIdx = $h3 + 1;
        $sheet->setCellValue("E{$rowIdx}", __('Opening balance'));
        $sheet->getStyle("E{$rowIdx}")->getFont()->setItalic(true);
        $this->setQtyCell($sheet, "I{$rowIdx}", (float) $theKho['opening_qty'], Alignment::HORIZONTAL_CENTER);
        $rowIdx++;

        foreach ($theKho['rows'] as $row) {
            $sheet->setCellValue("A{$rowIdx}", $row['stt']);
            $sheet->setCellValue("B{$rowIdx}", $row['doc_date']);
            $sheet->setCellValue("C{$rowIdx}", $row['receipt_code']);
            $sheet->setCellValue("D{$rowIdx}", $row['issue_code']);
            $sheet->setCellValue("E{$rowIdx}", $row['description']);
            $sheet->setCellValue("F{$rowIdx}", $row['movement_date']);
            $sheet->getStyle("A{$rowIdx}:D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($row['in_qty'] !== null) {
                $this->setQtyCell($sheet, "G{$rowIdx}", (float) $row['in_qty'], Alignment::HORIZONTAL_CENTER);
            }
            if ($row['out_qty'] !== null) {
                $this->setQtyCell($sheet, "H{$rowIdx}", (float) $row['out_qty'], Alignment::HORIZONTAL_CENTER);
            }
            $this->setQtyCell($sheet, "I{$rowIdx}", (float) $row['balance_qty'], Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }

        $sheet->setCellValue("E{$rowIdx}", __('Period total'));
        $sheet->setCellValue("F{$rowIdx}", 'x');
        $this->setQtyCell($sheet, "G{$rowIdx}", (float) $theKho['total_in'], Alignment::HORIZONTAL_CENTER);
        $this->setQtyCell($sheet, "H{$rowIdx}", (float) $theKho['total_out'], Alignment::HORIZONTAL_CENTER);
        $this->setQtyCell($sheet, "I{$rowIdx}", (float) $theKho['closing_qty'], Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValue("J{$rowIdx}", 'x');
        $sheet->getStyle("F{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("J{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->styleHighlightRow($sheet, "A{$rowIdx}:J{$rowIdx}", true);

        $this->styleDataGrid($sheet, "A{$h1}:J{$rowIdx}");

        $note1 = $rowIdx + 2;
        $sheet->mergeCells("A{$note1}:J{$note1}")
            ->setCellValue("A{$note1}", '- '.__('This ledger has :pages page(s), numbered from page 01 to page 01.', ['pages' => 1]));
        $sheet->mergeCells('A'.($note1 + 1).':J'.($note1 + 1))
            ->setCellValue('A'.($note1 + 1), '- '.__('Ledger opening date').': '.$period['from_formatted']);

        $this->writeThreeSignatures(
            $sheet,
            $note1 + 3,
            ['A', 'C'],
            ['E', 'F'],
            ['H', 'J'],
            __('Day ..... month ..... year .....'),
            __('STOREKEEPER')
        );

        $this->setColumnWidths($sheet, [
            'A' => 8,
            'B' => 13,
            'C' => 12,
            'D' => 12,
            'E' => 38,
            'F' => 14,
            'G' => 11,
            'H' => 11,
            'I' => 11,
            'J' => 18,
        ]);
    }

    /**
     * Tab 4: Tong hop tri gia vat tu hang hoa luan chuyen qua kho.
     *
     * @param  array<string, mixed>  $report
     */
    protected function populateTongHopSheet(Worksheet $sheet, array $report): void
    {
        $sheet->setTitle('Tong hop tri gia');
        $tongHop = $report['tong_hop'];
        $period = $report['period'];

        $sheet->mergeCells('A1:C1')->setCellValue('A1', __('MINISTRY OF NATIONAL DEFENCE'));
        $sheet->mergeCells('A2:C2')->setCellValue('A2', __('POLITICAL ACADEMY'));
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $this->writeCenteredTitles($sheet, 'A', 'L', 4, [
            [
                'text' => __('CONSOLIDATED VALUE OF MATERIALS AND GOODS TURNOVER THROUGH WAREHOUSES :period', ['period' => $period['period_upper']]),
                'bold' => true,
                'size' => 13,
            ],
        ]);

        $sheet->mergeCells('J5:L5')->setCellValue('J5', __('Unit of currency: VND (TitleCase)'));
        $sheet->getStyle('J5')->getFont()->setItalic(true);
        $sheet->getStyle('J5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $h1 = 6;
        $h2 = 7;
        $h3 = 8;

        $sheet->mergeCells("A{$h1}:A{$h2}")->setCellValue("A{$h1}", __('Content'));
        $sheet->mergeCells("B{$h1}:B{$h2}")->setCellValue("B{$h1}", __('Opening :unit inventory', ['unit' => $period['period_noun']]));
        $sheet->mergeCells("C{$h1}:F{$h1}")->setCellValue("C{$h1}", __('Receipts during :unit', ['unit' => $period['period_noun']]));
        $sheet->setCellValue("C{$h2}", __('From superior'));
        $sheet->setCellValue("D{$h2}", __('Self-purchased'));
        $sheet->setCellValue("E{$h2}", __('Other'));
        $sheet->setCellValue("F{$h2}", __('Total receipts'));
        $sheet->mergeCells("G{$h1}:K{$h1}")->setCellValue("G{$h1}", __('Issues during :unit', ['unit' => $period['period_noun']]));
        $sheet->setCellValue("G{$h2}", __('Internal usage'));
        $sheet->setCellValue("H{$h2}", __('Issued to unit'));
        $sheet->setCellValue("I{$h2}", __('Liquidation, sale'));
        $sheet->setCellValue("J{$h2}", __('Other'));
        $sheet->setCellValue("K{$h2}", __('Total issues'));
        $sheet->mergeCells("L{$h1}:L{$h2}")->setCellValue("L{$h1}", __('Closing :unit inventory', ['unit' => $period['period_noun']]));

        $formulaHeaders = ['A', '1', '2', '3', '4', '5=2+3+4', '6', '7', '8', '9', '10=6+7+8+9', '11=1+5-10'];
        foreach ($formulaHeaders as $idx => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit("{$colLetter}{$h3}", $label, DataType::TYPE_STRING);
        }

        $this->styleHeaderRange($sheet, "A{$h1}:L{$h3}");
        $sheet->getRowDimension($h1)->setRowHeight(22);
        $sheet->getRowDimension($h2)->setRowHeight(24);

        $rowIdx = 9;
        $sheet->setCellValue("A{$rowIdx}", __('I. HEADQUARTERS'));
        $this->writeTurnoverNumericRow($sheet, $rowIdx, 2, $tongHop['self_totals'], true);
        $this->styleHighlightRow($sheet, "A{$rowIdx}:L{$rowIdx}", true, 'F1F5F9');
        $rowIdx++;

        foreach ($tongHop['groups'] as $group) {
            $sheet->setCellValue("A{$rowIdx}", $group['label']);
            $this->writeTurnoverNumericRow($sheet, $rowIdx, 2, $group['totals'], true);
            $this->styleHighlightRow($sheet, "A{$rowIdx}:L{$rowIdx}", true, 'F8FAFC');
            $rowIdx++;

            foreach ($group['children'] as $child) {
                $sheet->setCellValue("A{$rowIdx}", $child['label']);
                $this->writeTurnoverNumericRow($sheet, $rowIdx, 2, $child, false);
                $rowIdx++;
            }
        }

        $sheet->setCellValue("A{$rowIdx}", __('II. SUBORDINATE UNITS'));
        $this->styleHighlightRow($sheet, "A{$rowIdx}:L{$rowIdx}", true, 'F8FAFC');
        $rowIdx++;

        $sheet->setCellValue("A{$rowIdx}", __('GRAND TOTAL (I+II)'));
        $this->writeTurnoverNumericRow($sheet, $rowIdx, 2, $tongHop['grand_totals'], true);
        $this->styleHighlightRow($sheet, "A{$rowIdx}:L{$rowIdx}", true, 'F1F5F9');

        $this->styleDataGrid($sheet, "A{$h1}:L{$rowIdx}");
        $this->writeThreeSignatures($sheet, $rowIdx + 2, ['A', 'C'], ['E', 'H'], ['J', 'L'], $period['end_date_sentence'], __('REPORT PREPARER'));
        $this->setColumnWidths($sheet, [
            'A' => 30,
            'B' => 15,
            'C' => 15,
            'D' => 15,
            'E' => 12,
            'F' => 15,
            'G' => 15,
            'H' => 15,
            'I' => 16,
            'J' => 12,
            'K' => 15,
            'L' => 16,
        ]);
    }

    /**
     * Write the 11 numeric turnover columns across Bieu 09 and Tong hop.
     *
     * @param  array<string, mixed>  $bucket
     */
    protected function writeTurnoverNumericRow(
        Worksheet $sheet,
        int $rowIdx,
        int $startColIndex,
        array $bucket,
        bool $alwaysWriteZero
    ): void {
        $fields = [
            ['key' => 'opening', 'always' => true],
            ['key' => 'in_superior', 'always' => $alwaysWriteZero],
            ['key' => 'in_self_purchase', 'always' => $alwaysWriteZero],
            ['key' => 'in_other', 'always' => $alwaysWriteZero],
            ['key' => 'in_total', 'always' => true],
            ['key' => 'out_use', 'always' => $alwaysWriteZero],
            ['key' => 'out_transfer', 'always' => $alwaysWriteZero],
            ['key' => 'out_sale_liquidation', 'always' => $alwaysWriteZero],
            ['key' => 'out_other', 'always' => $alwaysWriteZero],
            ['key' => 'out_total', 'always' => true],
            ['key' => 'closing', 'always' => true],
        ];

        foreach ($fields as $offset => $spec) {
            $val = (float) ($bucket[$spec['key']] ?? 0);
            if ($spec['always'] || abs($val) >= 0.01) {
                $colLetter = Coordinate::stringFromColumnIndex($startColIndex + $offset);
                $this->setMoneyCell($sheet, "{$colLetter}{$rowIdx}", $val);
            }
        }
    }

    protected function setMoneyCell(Worksheet $sheet, string $cell, float $value): void
    {
        $sheet->setCellValueExplicit($cell, round($value), DataType::TYPE_NUMERIC);
        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
        $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    protected function setQtyCell(
        Worksheet $sheet,
        string $cell,
        float $value,
        string $align = Alignment::HORIZONTAL_RIGHT
    ): void {
        $sheet->setCellValueExplicit($cell, round($value, 3), DataType::TYPE_NUMERIC);
        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::QTY_FORMAT);
        $sheet->getStyle($cell)->getAlignment()->setHorizontal($align);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function writeCenteredTitles(Worksheet $sheet, string $startCol, string $endCol, int $startRow, array $lines): void
    {
        foreach ($lines as $idx => $line) {
            $row = $startRow + $idx;
            $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}")->setCellValue("{$startCol}{$row}", $line['text']);
            $style = $sheet->getStyle("{$startCol}{$row}");
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $style->getFont()
                ->setBold((bool) ($line['bold'] ?? false))
                ->setItalic((bool) ($line['italic'] ?? false))
                ->setSize((int) ($line['size'] ?? 11));
        }
    }

    protected function styleHeaderRange(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true);
        $style->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $style->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('EEF1F5');
    }

    protected function styleHighlightRow(Worksheet $sheet, string $range, bool $bold, string $rgb = 'FAFBFC'): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold($bold);
        $style->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($rgb);
    }

    protected function styleDataGrid(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '64748B'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /**
     * @param  array{0: string, 1: string}  $leftCols
     * @param  array{0: string, 1: string}  $midCols
     * @param  array{0: string, 1: string}  $rightCols
     */
    protected function writeThreeSignatures(
        Worksheet $sheet,
        int $dateRow,
        array $leftCols,
        array $midCols,
        array $rightCols,
        string $dateText,
        string $leftRole
    ): void {
        $roleRow = $dateRow + 1;
        $hintRow = $roleRow + 1;

        $sheet->mergeCells("{$rightCols[0]}{$dateRow}:{$rightCols[1]}{$dateRow}")
            ->setCellValue("{$rightCols[0]}{$dateRow}", $dateText);
        $sheet->getStyle("{$rightCols[0]}{$dateRow}")->getFont()->setItalic(true);
        $sheet->getStyle("{$rightCols[0]}{$dateRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $blocks = [
            ['cols' => $leftCols, 'role' => $leftRole],
            ['cols' => $midCols, 'role' => __('HEAD OF DEPARTMENT (SECTION)')],
            ['cols' => $rightCols, 'role' => __('COMMANDER OF UNIT')],
        ];

        foreach ($blocks as $block) {
            [$c1, $c2] = $block['cols'];
            $sheet->mergeCells("{$c1}{$roleRow}:{$c2}{$roleRow}")->setCellValue("{$c1}{$roleRow}", $block['role']);
            $sheet->getStyle("{$c1}{$roleRow}")->getFont()->setBold(true);
            $sheet->getStyle("{$c1}{$roleRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->mergeCells("{$c1}{$hintRow}:{$c2}{$hintRow}")->setCellValue("{$c1}{$hintRow}", '('.__('Signature, full name').')');
            $sheet->getStyle("{$c1}{$hintRow}")->getFont()->setItalic(true);
            $sheet->getStyle("{$c1}{$hintRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
    }

    /**
     * @param  array<string, int|float>  $widths
     */
    protected function setColumnWidths(Worksheet $sheet, array $widths): void
    {
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }
}
