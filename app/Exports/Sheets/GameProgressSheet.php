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
 * Game Progress sheet: One row per unique (student, game) pair.
 */
class GameProgressSheet implements FromArray, WithTitle, WithHeadings, WithColumnFormatting, WithStyles, WithMapping
{
    private array $data;
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    public function title(): string
    {
        return 'Game Progress';
    }
    
    public function array(): array
    {
        return $this->data;
    }
    
    public function map($row): array
    {
        // Convert stars to visual representation
        $stars = $row['stars'] ?? 0;
        
        // Ensure stars is an integer (handle Collection or array cases)
        if (is_object($stars) || is_array($stars)) {
            $stars = 0;
        }
        $stars = (int) $stars;
        
        $starDisplay = str_repeat('★', $stars) . str_repeat('☆', max(0, 3 - $stars));
        
        return [
            $row['student_id'],
            $row['game_key'],
            $row['game_display_name'],
            $row['levels_completed'],
            $row['levels_available'],
            $row['completion_percent'],
            $row['highest_level_reached'],
            $row['best_score'],
            $starDisplay,
            $row['avg_score'],
            $row['accuracy_percent'],
            $row['attempts'],
            $row['play_minutes_game'],
            $row['last_played'] ? $row['last_played']->format('Y-m-d') : '',
            $row['class_avg_score'],
            $row['diff_vs_class'],
        ];
    }
    
    public function headings(): array
    {
        return [
            'Student ID',
            'Game Key',
            'Game Display Name',
            'Levels Completed',
            'Levels Available',
            'Completion %',
            'Highest Level Reached',
            'Best Score',
            'Stars',
            'Avg Score',
            'Accuracy %',
            'Attempts',
            'Play Minutes (Game)',
            'Last Played',
            'Class Avg Score',
            'Difference vs Class',
        ];
    }
    
    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_NUMBER,
            'E' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_NUMBER_00,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_TEXT, // Stars as text
            'J' => NumberFormat::FORMAT_NUMBER_00,
            'K' => NumberFormat::FORMAT_NUMBER_00,
            'L' => NumberFormat::FORMAT_NUMBER,
            'M' => NumberFormat::FORMAT_NUMBER,
            'N' => NumberFormat::FORMAT_DATE_YYYYMMDD,
            'O' => NumberFormat::FORMAT_NUMBER_00,
            'P' => NumberFormat::FORMAT_NUMBER_00,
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
        
        // Center align stars column
        $sheet->getStyle('I:I')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        return [];
    }
}
