<?php

namespace App\Exports;

use App\Models\Company;
use App\Models\GoalLoanCase;
use App\Services\Goal\GoalBranchMisService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Vertical Mail-to-Bank Excel template:
 * Top block = Customer Details (prefilled, matching email body).
 * Bottom block = original 2-column vertical Mail-to-Bank template (label | empty value) for the bank to fill.
 */
class GoalPmsBankMailExport implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    /** @var list<array{0:string,1:string}> */
    protected array $customerRows;

    /** @var list<array{0:string,1:string}> */
    protected array $pairs;

    /** 1-based row index where the red "Code | Goal Corporation PVT LTD" header starts. */
    protected int $templateStartRow;

    public function __construct(GoalLoanCase $case, ?GoalBranchMisService $mis = null)
    {
        $case->loadMissing(['orgUnit', 'disbursements', 'bankApplications']);
        $disb = $case->disbursements->whereNotNull('verified_at')->sortByDesc('disbursed_on')->first()
            ?? $case->disbursements->sortByDesc('disbursed_on')->first();
        $app = $case->bankApplications->sortByDesc('id')->first();
        $loginId = trim((string) (
            $app?->application_ref
            ?: $app?->bank_login_id
            ?: data_get($case->branch_mis, 'application_number')
            ?: data_get($case->branch_mis, 'lan_number')
            ?: ''
        ));
        // Keep amount numeric (not "₹ 4,50,000" text) so Excel does not flag "number formatted as text".
        $disbAmt = $disb?->amount !== null
            ? (float) $disb->amount
            : ($case->disbursed_amount !== null ? (float) $case->disbursed_amount : '—');
        $disbDate = $disb?->disbursed_on
            ? $disb->disbursed_on->format('d M Y')
            : '—';

        $this->customerRows = [
            ['Customer Details', ''],
            ['Customer name', (string) ($case->customer_name ?: '—')],
            ['Bank Login ID', $loginId !== '' ? $loginId : '—'],
            ['Loan disbursement amount', $disbAmt],
            ['Disbursement date', $disbDate],
            ['Case reference', (string) ($case->case_no ?: '—')],
            ['Product', (string) ($case->product ?: '—')],
            ['Lender', (string) ($case->lender_name ?: ($app?->lender_name ?: '—'))],
            ['Branch', (string) ($case->orgUnit?->name ?: '—')],
        ];

        $this->pairs = ($mis ?? app(GoalBranchMisService::class))->bankMailVerticalPairs($case, true);
        // Customer rows + 1 blank separator row, then template starts
        $this->templateStartRow = count($this->customerRows) + 2;
    }

    public function array(): array
    {
        return array_merge(
            $this->customerRows,
            [['', '']],
            $this->pairs
        );
    }

    public function title(): string
    {
        return 'Mail to Bank';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 36,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $custEnd = count($this->customerRows);
        $tplStart = $this->templateStartRow;
        $tplEnd = $tplStart + max(1, count($this->pairs)) - 1;

        $baseStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'wrapText' => true,
            ],
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
            ],
        ];

        // Top Customer Details block
        $sheet->getStyle("A1:B{$custEnd}")->applyFromArray($baseStyle);

        // Format the disbursement amount cell as a rupee number (value stays numeric).
        foreach ($this->customerRows as $i => $row) {
            if ($row[0] === 'Loan disbursement amount' && is_float($row[1])) {
                $sheet->getStyle('B'.($i + 1))->getNumberFormat()
                    ->setFormatCode('"₹ "#,##0');
                $sheet->getStyle('B'.($i + 1))->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }
        }
        $sheet->mergeCells('A1:B1');
        $sheet->getStyle('A1:B1')->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E78'],
            ],
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => 'Calibri',
                'size' => 11,
            ],
        ]);
        $sheet->getStyle("A2:A{$custEnd}")->getFont()->setBold(true);

        // Original vertical Mail-to-Bank template block
        $sheet->getStyle("A{$tplStart}:B{$tplEnd}")->applyFromArray($baseStyle);
        $sheet->getStyle("A{$tplStart}:B{$tplStart}")->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'C00000'],
            ],
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => 'Calibri',
                'size' => 11,
            ],
        ]);
        if ($tplEnd > $tplStart) {
            $sheet->getStyle('A'.($tplStart + 1).":A{$tplEnd}")->getFont()->setBold(true);
        }

        for ($r = 1; $r <= $tplEnd; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        return [];
    }

    /**
     * Company title used in the red header (ops template).
     */
    public static function companyHeaderTitle(): string
    {
        $name = trim((string) (Company::query()->value('name') ?: 'Goal Corporation'));
        if ($name === '') {
            $name = 'Goal Corporation';
        }
        if (! preg_match('/\bpvt\.?\s*ltd\.?\b/i', $name)) {
            $name = rtrim($name).' PVT LTD';
        }

        return $name;
    }
}
