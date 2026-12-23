<?php

namespace App\Exports;

use App\Services\ReportBuilder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummaryExport implements FromCollection, WithHeadings, WithStyles
{
    public function __construct(private ReportBuilder $builder)
    {
    }

    public function collection()
    {
        return collect($this->builder->build()['rows'])->map(fn($r) => [
            $r['label'], $r['opening'], $r['receipts'], $r['payments'], $r['adjustments'], $r['net'], $r['closing'],
        ]);
    }

    public function headings(): array
    {
        return ['Period', 'Opening (₹)', 'Receipts (₹)', 'Payments (₹)', 'Adjustments (₹)', 'Net (₹)', 'Closing (₹)'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
