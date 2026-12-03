<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\{
    FromArray,
    WithTitle,
    WithHeadings,
    WithColumnFormatting,
    WithStyles,
    WithMapping
};
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Badges sheet: One row per badge earned in the period.
 */
class BadgesSheet implements FromArray, WithTitle, WithHeadings, WithColumnFormatting, WithStyles, WithMapping
{
    private array $data;
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    public function title(): string
    {
        return 'Badges';
    }
    
    public function array(): array
    {
        return $this->data;
    }
    
    public function map($row): array
    {
        return [
            $row['student_id'],
            $row['badge_name'],
            $row['badge_type'],
            $row['badge_level'],
            $row['value'],
            $row['date_earned']->format('Y-m-d'),
        ];
    }
    
    public function headings(): array
    {
        return [
            'Student ID',
            'Badge Name',
            'Badge Type',
            'Badge Level',
            'Value',
            'Date Earned',
        ];
    }
    
    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_NUMBER,
            'E' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_DATE_YYYYMMDD,
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        // Bold header row
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        
        // Freeze top row
        $sheet->freezePane('A2');
        
        // Auto-filter
        $sheet->setAutoFilter('A1:F1');
        
        // Auto-size all columns
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        return [];
    }
}
