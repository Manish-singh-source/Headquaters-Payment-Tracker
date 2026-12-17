<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BankStatementSampleExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return ['Date', 'Narration', 'Debit', 'Credit', 'Balance'];
    }

    public function array(): array
    {
        return [
            ['05/12/2026', 'NEFT - Gupta Developers - Project advance', 0, 300000, 800000],
            ['11/12/2026', 'HDFC2612110045678 - Sharma Construction', 125000, 0, 675000],
            ['16/12/2026', 'UPI - Site refreshments and supplies', 6200, 0, 668800],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
