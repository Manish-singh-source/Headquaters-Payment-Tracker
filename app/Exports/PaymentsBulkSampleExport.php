<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentsBulkSampleExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return ['Date (DD/MM/YYYY)', 'Payee Name', 'Amount Due (₹)', 'Amount to Release (₹)', 'Remarks', 'Bank (optional)'];
    }

    public function array(): array
    {
        return [
            ['18/12/2026', 'ABC Contractors Pvt Ltd', 500000, 450000, 'Work order #101', ''],
            ['18/12/2026', 'XYZ Suppliers',           120000, 120000, 'Material supply invoice', ''],
            ['19/12/2026', 'Patel Engineering',        75000,  70000,  '', ''],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
