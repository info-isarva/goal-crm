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
 * Vertical Mail-to-Bank Excel template (label | empty value) for the bank to fill and return.
 */
class GoalPmsBankMailExport implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    /** @var list<array{0:string,1:string}> */
    protected array $pairs;

    public function __construct(GoalLoanCase $case, ?GoalBranchMisService $mis = null)
    {
        $this->pairs = ($mis ?? app(GoalBranchMisService::class))->bankMailVerticalPairs($case, true);
    }

    public function array(): array
    {
        return $this->pairs;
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
        $last = max(1, count($this->pairs));
        $range = "A1:B{$last}";

        $sheet->getStyle($range)->applyFromArray([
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
        ]);

        $sheet->getStyle('A1:B1')->applyFromArray([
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

        $sheet->getStyle("A2:A{$last}")->getFont()->setBold(true);

        for ($r = 1; $r <= $last; $r++) {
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
