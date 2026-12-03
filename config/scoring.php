<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Star Thresholds
    |--------------------------------------------------------------------------
    |
    | Minimum score required to earn each star level.
    | Used in student dashboard and game feedback.
    |
    */
    'stars' => [
        'three' => 80,  // 3 stars: 80% or higher
        'two' => 60,    // 2 stars: 60-79%
        'one' => 1,     // 1 star: 1-59%
    ],

    /*
    |--------------------------------------------------------------------------
    | Mastery Level Thresholds
    |--------------------------------------------------------------------------
    |
    | Accuracy thresholds for determining student mastery level.
    | Used in teacher dashboard and student progress tracking.
    |
    */
    'mastery' => [
        'mastered' => 80,         // 80%+ = Mastered
        'developing' => 50,       // 50-79% = Developing
        'needs_practice' => 0,    // <50% = Needs practice
    ],
];
