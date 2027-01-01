<?php

namespace App\Http\Controllers\Goal;

use App\Http\Controllers\Controller;
use App\Library\MpdfDocument;
use App\Services\Goal\GoalAnalyticsMisService;
use App\Services\Goal\GoalDashboardService;
use App\Services\Goal\GoalMisReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GoalMisReportController extends Controller
{
    /** Row index (0-based) of the export totals row, styled bold in Excel. */
    protected ?int $xlsxTotalRowIndex = null;

    public function __construct(
        protected GoalMisReportService $reports,
        protected GoalAnalyticsMisService $analytics
    ) {}

    public function show(string $report)
    {
        $user = auth()->user();
        $this->authorizeMis($user);

        if (! isset(GoalMisReportService::REPORTS[$report])) {
            abort(404, 'Unknown MIS report.');
        }
        if (! $this->reports->userCanAccessReport($user, $report)) {
            abort(403, 'This MIS report is not available for your role.');
        }

        $filters = $this->requestFilters();
        $reportData = $this->safeBuild($user, $report, $filters);
        $scopeIds = $this->analytics->resolveScopeIds($user, $filters);
        $filterOptions = $this->analytics->filterOptions($user, $scopeIds);
        $fyOptions = $this->analytics->fyOptions();
        $fyRangeMap = app(\App\Services\FinancialYearService::class)->fyRangeMap();

        return view('goal.mis-reports.show', [
            'report' => $reportData,
            'user' => $user,
            'filterOptions' => $filterOptions,
            'fyOptions' => $fyOptions,
            'fyRangeMap' => $fyRangeMap,
            'filters' => $reportData['filters'] ?? $filters,
            'catalog' => $this->reports->catalogForUser($user),
        ]);
    }

    public function export(Request $request, string $report)
    {
        $user = auth()->user();
        $this->authorizeMis($user);

        if (! isset(GoalMisReportService::REPORTS[$report])) {
            abort(404, 'Unknown MIS report.');
        }
        if (! $this->reports->userCanAccessReport($user, $report)) {
            abort(403, 'This MIS report is not available for your role.');
        }

        $format = strtolower((string) $request->input('format', 'xlsx'));
        if (! in_array($format, ['pdf', 'excel', 'xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }
        if ($format === 'excel') {
            $format = 'xlsx';
        }

        $filters = $this->requestFilters();
        $reportData = $this->safeBuild($user, $report, $filters);
        $stamp = now()->format('Ymd-His');
        $slug = str_replace('_', '-', $report);
        $title = ($reportData['title'] ?? 'MIS Report').' Export';

        if ($format === 'pdf') {
            $download = ! $request->boolean('inline');

            return MpdfDocument::fromView(
                'goal.mis-reports.export-pdf',
                [
                    'title' => $title,
                    'report' => $reportData,
                    'owner' => $user,
                    'generatedAt' => now(),
                ],
                $slug.'-'.$stamp.'.pdf',
                $download,
                'A4-L'
            );
        }

        $plain = $request->boolean('plain');
        $rows = $this->exportRows($reportData, $title, $user, $plain);

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $slug.'-'.$stamp.'.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return $this->streamXlsx($rows, $slug.'-'.$stamp.'.xlsx', $reportData['title'] ?? 'MIS', $plain);
    }

    protected function exportRows(array $report, string $title, $user, bool $plain = false): array
    {
        $rows = [];
        if (! $plain) {
            $rows[] = ['Report', $title];
            $rows[] = ['Generated At', now()->format('d M Y H:i')];
            $rows[] = ['Generated For', $user->name];
            $rows[] = ['Scope', $report['scope_label'] ?? '—'];
            $rows[] = ['Period', $report['period_label'] ?? ''];
            // KPI summary is shown on screen / PDF only — not in Excel/CSV exports.
            $rows[] = [];
        }

        $columns = $report['columns'] ?? [];
        $header = array_map(fn ($c) => $c['label'] ?? ($c['key'] ?? ''), $columns);
        if ($header !== []) {
            $rows[] = $header;
        }
        foreach (($report['rows'] ?? []) as $row) {
            $line = [];
            foreach ($columns as $col) {
                $key = $col['key'] ?? '';
                if ($key === '' || str_starts_with($key, '_')) {
                    continue;
                }
                $line[] = $row[$key] ?? '';
            }
            $rows[] = $line;
        }

        // Optional totals row (e.g. Pay-in Comparison): "Total" in the first column.
        $totals = $report['totals'] ?? [];
        if ($totals !== [] && ($report['rows'] ?? []) !== []) {
            $line = [];
            $first = true;
            foreach ($columns as $col) {
                $key = $col['key'] ?? '';
                if ($key === '' || str_starts_with($key, '_')) {
                    continue;
                }
                $line[] = $totals[$key] ?? ($first ? 'Total' : '');
                $first = false;
            }
            $rows[] = $line;
            $this->xlsxTotalRowIndex = count($rows) - 1;
        }

        return $rows;
    }

    protected function streamXlsx(array $rows, string $filename, string $sheetName = 'MIS', bool $plain = false): StreamedResponse
    {
        $sheetName = substr(preg_replace('/[^\w\s\-]/', '', $sheetName) ?: 'MIS', 0, 31);

        return response()->streamDownload(function () use ($rows, $sheetName, $plain) {
            // Determine max columns across all rows for banner merge & column widths.
            $maxCols = 2;
            foreach ($rows as $r) {
                $maxCols = max($maxCols, count($r));
            }

            // Build structured rows with style indices:
            // 0 = default, 1 = title banner, 2 = meta label, 3 = meta value,
            // 4 = table header (dark green, white bold), 5 = data cell, 6 = data cell alt (zebra)
            $colWidths = array_fill(0, $maxCols, 14);
            $sheet = '';
            $merges = [];

            // Identify section headers: row 1 is banner, 'KPI' row is KPI table header,
            // and the first row after the second blank row is the main report table header.
            $blankCount = 0;
            $hasKpi = collect($rows)->contains(fn ($r) => ($r[0] ?? null) === 'KPI');
            $inKpiTable = false;
            $inMainTable = false;
            $mainDataIdx = 0;

            foreach ($rows as $rIdx => $cols) {
                $rowNum = $rIdx + 1;
                $vals = array_values($cols);

                if ($vals === []) {
                    $blankCount++;
                    $inKpiTable = false;
                    $inMainTable = false;
                    $sheet .= '<row r="'.$rowNum.'" ht="10" customHeight="1"/>';
                    continue;
                }

                // Row 1: Title banner merged across all columns
                if (! $plain && $rIdx === 0) {
                    $titleText = 'GOAL CORPORATION — '.(string) ($vals[1] ?? $vals[0] ?? $sheetName);
                    $sheet .= '<row r="1" ht="28" customHeight="1">';
                    for ($c = 0; $c < $maxCols; $c++) {
                        $cell = $this->xlsxCellRef($c, 1);
                        if ($c === 0) {
                            $safe = htmlspecialchars($titleText, ENT_QUOTES | ENT_XML1);
                            $sheet .= '<c r="'.$cell.'" s="1" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
                        } else {
                            $sheet .= '<c r="'.$cell.'" s="1"/>';
                        }
                    }
                    $sheet .= '</row>';
                    if ($maxCols > 1) {
                        $merges[] = 'A1:'.$this->xlsxCellRef($maxCols - 1, 1);
                    }
                    continue;
                }

                // Metadata rows (before first blank line)
                if (! $plain && $blankCount === 0) {
                    $sheet .= '<row r="'.$rowNum.'" ht="20" customHeight="1">';
                    foreach ($vals as $cIdx => $val) {
                        $str = (string) $val;
                        $colWidths[$cIdx] = max($colWidths[$cIdx], min(42, mb_strlen($str) + 4));
                        $cell = $this->xlsxCellRef($cIdx, $rowNum);
                        $safe = htmlspecialchars($str, ENT_QUOTES | ENT_XML1);
                        $style = $cIdx === 0 ? 2 : 3;
                        $sheet .= '<c r="'.$cell.'" s="'.$style.'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
                    }
                    $sheet .= '</row>';
                    continue;
                }

                // KPI section (between 1st and 2nd blank line)
                if (! $plain && $hasKpi && $blankCount === 1) {
                    $isHdr = ! $inKpiTable;
                    $inKpiTable = true;
                    $ht = $isHdr ? 23 : 20;
                    $sheet .= '<row r="'.$rowNum.'" ht="'.$ht.'" customHeight="1">';
                    foreach ($vals as $cIdx => $val) {
                        $str = (string) $val;
                        $colWidths[$cIdx] = max($colWidths[$cIdx], min(42, mb_strlen($str) + 4));
                        $cell = $this->xlsxCellRef($cIdx, $rowNum);
                        $safe = htmlspecialchars($str, ENT_QUOTES | ENT_XML1);
                        $style = $isHdr ? 4 : ($cIdx === 0 ? 2 : 5);
                        $sheet .= '<c r="'.$cell.'" s="'.$style.'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
                    }
                    $sheet .= '</row>';
                    continue;
                }

                // Main report table (after 2nd blank line)
                $isHdr = ! $inMainTable;
                $inMainTable = true;
                if (! $isHdr) {
                    $mainDataIdx++;
                }
                $ht = $isHdr ? 24 : 20;
                $rowStyle = $isHdr ? 4 : (($mainDataIdx % 2 === 0) ? 6 : 5);
                if ($this->xlsxTotalRowIndex !== null && $rIdx === $this->xlsxTotalRowIndex) {
                    $rowStyle = 2; // bold, light grey — totals row
                }
                $sheet .= '<row r="'.$rowNum.'" ht="'.$ht.'" customHeight="1">';
                foreach ($vals as $cIdx => $val) {
                    $str = (string) $val;
                    $colWidths[$cIdx] = max($colWidths[$cIdx], min(42, mb_strlen($str) + 5));
                    $cell = $this->xlsxCellRef($cIdx, $rowNum);
                    $safe = htmlspecialchars($str, ENT_QUOTES | ENT_XML1);
                    $sheet .= '<c r="'.$cell.'" s="'.$rowStyle.'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
                }
                $sheet .= '</row>';
            }

            $colsXml = '<cols>';
            foreach ($colWidths as $idx => $w) {
                $colNum = $idx + 1;
                $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.number_format($w, 1, '.', '').'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';

            $mergeXml = '';
            if ($merges !== []) {
                $mergeXml = '<mergeCells count="'.count($merges).'">';
                foreach ($merges as $ref) {
                    $mergeXml .= '<mergeCell ref="'.$ref.'"/>';
                }
                $mergeXml .= '</mergeCells>';
            }

            $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="4">'
                .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                .'</fonts>'
                .'<fills count="5">'
                .'<fill><patternFill patternType="none"/></fill>'
                .'<fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/><bgColor indexed="64"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
                .'</fills>'
                .'<borders count="2">'
                .'<border><left/><right/><top/><bottom/><diagonal/></border>'
                .'<border>'
                .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
                .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
                .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
                .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
                .'<diagonal/>'
                .'</border>'
                .'</borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="7">'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'</cellXfs>'
                .'</styleSheet>';

            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.htmlspecialchars($sheetName, ENT_QUOTES | ENT_XML1).'" sheetId="1" r:id="rId1"/></sheets></workbook>';
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .$colsXml.'<sheetData>'.$sheet.'</sheetData>'.$mergeXml.'</worksheet>';
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>';
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>';
            $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>';

            $tmp = tempnam(sys_get_temp_dir(), 'mis_xlsx_');
            $zip = new \ZipArchive;
            $zip->open($tmp, \ZipArchive::OVERWRITE);
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
            $zip->addFromString('xl/styles.xml', $stylesXml);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->close();
            readfile($tmp);
            @unlink($tmp);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected function xlsxCellRef(int $col, int $row): string
    {
        $letters = '';
        $n = $col;
        do {
            $letters = chr(65 + ($n % 26)).$letters;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);

        return $letters.$row;
    }

    protected function authorizeMis($user): void
    {
        if (! GoalDashboardService::userUsesGoalDashboard($user)) {
            abort(403, 'Unauthorized action.');
        }

        // Report Permission grid (Super Admin) or the built-in rule decides.
        if (! app(GoalMisReportService::class)->canUseMis($user)) {
            abort(403, 'MIS Reports are not available for this role.');
        }
    }

    protected function requestFilters(): array
    {
        $period = app(\App\Services\FinancialYearService::class)->resolveReportPeriod(
            request('fy'),
            request('date_from'),
            request('date_to')
        );

        return [
            'fy' => $period['fy'],
            'date_from' => $period['date_from'],
            'date_to' => $period['date_to'],
            'region' => request('region'),
            'cluster' => request('cluster'),
            'branch' => request('branch'),
            'product' => request('product'),
            'owner' => request('owner'),
            'lead_source' => request('lead_source'),
            'lead_status' => request('lead_status'),
            'login_status' => in_array(request('login_status'), ['login', 'sanctioned', 'disbursed', 'completed'], true) ? request('login_status') : '',
            'q' => (string) request('q', ''),
        ];
    }

    protected function safeBuild($user, string $report, array $filters): array
    {
        try {
            return $this->reports->build($user, $report, $filters);
        } catch (Throwable $e) {
            report($e);

            [$title, $group, $description] = GoalMisReportService::REPORTS[$report]
                ?? ['MIS Report', 'operational', ''];

            return [
                'key' => $report,
                'title' => $title,
                'description' => $description,
                'group' => $group,
                'filters' => $filters,
                'scope_label' => '—',
                'period_label' => '',
                'fy' => $filters['fy'] ?? '',
                'generated_at' => now(),
                'kpis' => [],
                'charts' => [],
                'columns' => [],
                'rows' => [],
                'search_keys' => [],
                'load_error' => 'Unable to load this report. Please try again.',
            ];
        }
    }
}
