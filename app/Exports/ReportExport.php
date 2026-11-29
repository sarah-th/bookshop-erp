<?php

namespace App\Exports;

use App\Exports\Concerns\BindsStringsAsText;
use App\Reports\TabularReport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Excel version of a TabularReport: title, filter lines, then the table.
 * Amounts stay numeric (2 decimals); text and dates are written as text.
 */
class ReportExport implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithTitle
{
    use BindsStringsAsText;

    private int $headingRow = 0;

    private int $lastRow = 0;

    public function __construct(private readonly TabularReport $report) {}

    public function title(): string
    {
        // Sheet names: max 31 chars, no : \ / ? * [ ]
        return mb_substr(str_replace([':', '\\', '/', '?', '*', '[', ']'], '', $this->report->title()), 0, 31);
    }

    public function array(): array
    {
        $columns = $this->report->columns();
        $sheet = [[$this->report->title()]];

        foreach ($this->report->meta() as $label => $value) {
            $sheet[] = [$label, (string) $value];
        }

        $sheet[] = [];
        $sheet[] = array_column($columns, 'label');
        $this->headingRow = count($sheet);

        foreach ($this->report->rows() as $row) {
            $sheet[] = $this->cells($row['cells'], $columns);
        }

        if (($totals = $this->report->totals()) !== null) {
            $sheet[] = $this->cells($totals, $columns);
        }

        $this->lastRow = count($sheet);

        return $sheet;
    }

    private function cells(array $values, array $columns): array
    {
        return array_map(function ($value, $column) {
            if ($value === null || $value === '') {
                return '';
            }

            return match ($column['type']) {
                'money', 'percent' => is_numeric($value) ? round((float) $value, 2) + 0.0 : (string) $value,
                'number' => is_numeric($value) ? (float) $value : (string) $value,
                default => TabularReport::format($value, $column['type']),
            };
        }, $values, $columns);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $columns = $this->report->columns();
                $lastColumn = Coordinate::stringFromColumnIndex(count($columns));

                $sheet->setRightToLeft(app()->getLocale() === 'ar');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

                $heading = $sheet->getStyle("A{$this->headingRow}:{$lastColumn}{$this->headingRow}");
                $heading->getFont()->setBold(true);
                $heading->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');

                if ($this->report->totals() !== null) {
                    $sheet->getStyle("A{$this->lastRow}:{$lastColumn}{$this->lastRow}")->getFont()->setBold(true);
                }

                foreach ($columns as $i => $column) {
                    $format = match ($column['type']) {
                        'money' => '#,##0.00',
                        'percent' => '0.0"%"',
                        default => null,
                    };

                    if ($format) {
                        $letter = Coordinate::stringFromColumnIndex($i + 1);
                        $sheet->getStyle("{$letter}".($this->headingRow + 1).":{$letter}{$this->lastRow}")
                            ->getNumberFormat()->setFormatCode($format);
                    }
                }
            },
        ];
    }
}
