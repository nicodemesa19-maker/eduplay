<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use App\Exports\Sheets\{
    InfoSheet,
    StudentsSheet,
    GameProgressSheet,
    BadgesSheet,
    ClassSummarySheet
};

/**
 * Main export class for student progress data.
 * 
 * Creates a multi-sheet Excel workbook with:
 * - Info: Metadata and definitions
 * - Students: One row per student
 * - Game Progress: One row per (student, game)
 * - Badges: One row per badge earned
 * - Class Summary: One row per (classroom, game)
 */
class StudentProgressExport implements WithMultipleSheets
{
    private array $data;
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    /**
     * Return array of sheet instances
     */
    public function sheets(): array
    {
        return [
            new InfoSheet($this->data['info']),
            new StudentsSheet($this->data['students']),
            new GameProgressSheet($this->data['game_progress']),
            new BadgesSheet($this->data['badges']),
            new ClassSummarySheet($this->data['class_summary']),
        ];
    }
}
