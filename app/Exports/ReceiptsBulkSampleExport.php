<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReceiptsBulkSampleExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return ['Date (DD/MM/YYYY)', 'Received From (Debtor)', 'Amount (₹)', 'Reference / UTR', 'Remarks', 'Bank (optional)'];
    }

    public function array(): array
    {
        return [
            ['18/12/2026', 'Gupta Developers',        250000, 'NEFT2612180012345', 'Project advance Q4', ''],
            ['18/12/2026', 'Jain Infrastructure Ltd', 175000, 'RTGS2612180067890', '', ''],
            ['19/12/2026', 'Kumar Real Estate',        90000, 'UPI2612190099001',  'Partial payment', ''],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
