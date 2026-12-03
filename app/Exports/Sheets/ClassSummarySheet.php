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
 * Class Summary sheet: One row per (classroom, game) pair.
 */
class ClassSummarySheet implements FromArray, WithTitle, WithHeadings, WithColumnFormatting, WithStyles, WithMapping
{
    private array $data;
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    public function title(): string
    {
        return 'Class Summary';
    }
    
    public function array(): array
    {
        return $this->data;
    }
    
    public function map($row): array
    {
        return [
            $row['classroom'],
            $row['game_display_name'],
            $row['active_students'],
            $row['avg_completion_percent'],
            $row['avg_score'],
            $row['avg_accuracy_percent'],
        ];
    }
    
    public function headings(): array
    {
        return [
            'Classroom',
            'Game Display Name',
            'Active Students',
            'Avg Completion %',
            'Avg Score',
            'Avg Accuracy %',
        ];
    }
    
    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_NUMBER,
            'D' => NumberFormat::FORMAT_NUMBER_00,
            'E' => NumberFormat::FORMAT_NUMBER_00,
            'F' => NumberFormat::FORMAT_NUMBER_00,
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
