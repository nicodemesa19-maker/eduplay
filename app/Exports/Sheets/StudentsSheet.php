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
 * Students sheet: One row per student with aggregated metrics.
 */
class StudentsSheet implements FromArray, WithTitle, WithHeadings, WithColumnFormatting, WithStyles, WithMapping
{
    private array $data;
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    public function title(): string
    {
        return 'Students';
    }
    
    public function array(): array
    {
        return $this->data;
    }
    
    public function map($row): array
    {
        return [
            $row['student_id'],
            $row['student_name'],
            $row['grade_level'],
            $row['classroom'],
            $row['teacher'],
            $row['last_active_date'] ? $row['last_active_date']->format('Y-m-d') : '',
            $row['days_inactive'],
            $row['total_sessions'],
            $row['total_play_minutes'],
            $row['avg_session_minutes'],
            $row['current_streak'],
            $row['longest_streak'],
            $row['overall_completion'],
            $row['overall_accuracy'],
            $row['badges_earned'],
            $row['status_flags'],
        ];
    }
    
    public function headings(): array
    {
        return [
            'Student ID',
            'Student Name',
            'Grade Level',
            'Classroom',
            'Teacher',
            'Last Active Date',
            'Days Inactive',
            'Total Sessions',
            'Total Play Minutes',
            'Avg Session Minutes',
            'Current Streak',
            'Longest Streak',
            'Overall Completion %',
            'Overall Accuracy %',
            'Badges Earned',
            'Status Flags',
        ];
    }
    
    public function columnFormats(): array
    {
        return [
            'F' => NumberFormat::FORMAT_DATE_YYYYMMDD,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_NUMBER_00,
            'K' => NumberFormat::FORMAT_NUMBER,
            'L' => NumberFormat::FORMAT_NUMBER,
            'M' => NumberFormat::FORMAT_NUMBER_00,
            'N' => NumberFormat::FORMAT_NUMBER_00,
            'O' => NumberFormat::FORMAT_NUMBER,
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        // Bold header row
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        
        // Freeze top row
        $sheet->freezePane('A2');
        
        // Auto-filter
        $sheet->setAutoFilter('A1:P1');
        
        // Auto-size all columns
        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        return [];
    }
}
