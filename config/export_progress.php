<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Status Flag Thresholds
    |--------------------------------------------------------------------------
    |
    | These thresholds determine when status flags are applied to students
    | in the export. Adjust these values to match your school's policies.
    |
    */
    'flags' => [
        // Number of days without activity to trigger "Inactive" flag
        'inactive_days' => 7,
        
        // Accuracy percentage below this triggers "Low accuracy" flag
        'low_accuracy' => 60,
        
        // Completion percentage threshold for "Needs support" flag
        'needs_support_completion' => 30,
        
        // Minimum sessions required before triggering "Needs support" flag
        'needs_support_sessions' => 3,
        
        // Accuracy threshold for "Top performer" flag
        'top_performer_accuracy' => 90,
        
        // Completion threshold for "Top performer" flag
        'top_performer_completion' => 80,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Default Date Range
    |--------------------------------------------------------------------------
    |
    | When no date range is specified, the export will default to this many
    | days back from today. Most teachers want to see the past week.
    |
    */
    'default_days' => 7,
    
    /*
    |--------------------------------------------------------------------------
    | Query Timeout
    |--------------------------------------------------------------------------
    |
    | Maximum time (in seconds) to wait for database queries. This should be
    | well below PHP's max_execution_time to allow for processing.
    |
    */
    'query_timeout' => 30,
    
    /*
    |--------------------------------------------------------------------------
    | Student ID Formatting
    |--------------------------------------------------------------------------
    |
    | Format for student IDs when student_id_number is not set.
    | Uses the student's creation year and zero-padded ID.
    |
    */
    'student_id_format' => 'YEAR-####',  // e.g., 2024-0031
];
