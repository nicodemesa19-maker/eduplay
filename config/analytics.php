<?php

return [
    /*
    |--------------------------------------------------------------------------
    | School Timezone
    |--------------------------------------------------------------------------
    |
    | The timezone used for calculating activity windows, streaks, and
    | days inactive. All date comparisons use this timezone for consistency.
    | Database remains in UTC, but calculations use school local time.
    |
    */
    'school_timezone' => env('SCHOOL_TIMEZONE', 'Asia/Manila'),

    /*
    |--------------------------------------------------------------------------
    | Metric Thresholds
    |--------------------------------------------------------------------------
    |
    | These thresholds determine student status flags and classifications.
    | Used consistently across dashboard and exports.
    |
    */
    'thresholds' => [
        // Mastery thresholds (percentage)
        'mastery_needs_support' => 60,     // Below this = needs encouragement
        'mastery_good' => 80,              // At or above = mastered/on track
        
        // Activity thresholds
        'inactive_days' => 7,              // Days without play = inactive status
        'min_activity_on_track' => 1,      // Min days active this week for "on track"
        
        // Performance thresholds
        'weak_levels_threshold' => 3,      // Number of weak levels (< 60%) to flag
        'slowdown_ratio' => 0.5,           // Activity drop detection (50% of previous week)
        'min_data_levels' => 3,            // Minimum scored levels for meaningful status
        
        // Streak thresholds
        'streak_max_gap_days' => 1,        // Max days since last activity to maintain streak (0=today, 1=yesterday)
    ],

    /*
    |--------------------------------------------------------------------------
    | Status Labels
    |--------------------------------------------------------------------------
    |
    | Human-readable labels for student status classifications.
    | Displayed in dashboard and exports.
    |
    */
    'status_labels' => [
        'never_started'      => 'Not started',
        'not_enough_data'    => 'Not enough data',
        'inactive'           => 'Inactive',
        'needs_encouragement' => 'Needs encouragement',
        'slowing_down'       => 'Slowing down',
        'on_track'           => 'On track',
        'low_activity'       => 'Low activity',
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Bands
    |--------------------------------------------------------------------------
    |
    | Classification bands for mastery scores. Used for color coding
    | and visual indicators in dashboard.
    |
    */
    'bands' => [
        'mastered'   => ['min' => 80, 'label' => 'Mastered',            'color' => 'green'],
        'developing' => ['min' => 60, 'label' => 'Developing',          'color' => 'yellow'],
        'support'    => ['min' => 0,  'label' => 'Needs encouragement', 'color' => 'red'],
    ],
];
