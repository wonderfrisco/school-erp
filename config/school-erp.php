<?php
/**
 * School ERP — application-level constants.
 *
 * Values that were previously hardcoded in controllers/services/views now
 * live here so they can be changed in one place or overridden via .env.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    | Default number of records per page across all listing pages.
    */
    'pagination' => (int) env('ERP_PAGINATION', 20),

    /*
    |--------------------------------------------------------------------------
    | Queue names
    |--------------------------------------------------------------------------
    */
    'queues' => [
        'reports'       => env('QUEUE_REPORTS',        'reports'),
        'documents'     => env('QUEUE_DOCUMENTS',      'default'),
        'notifications' => env('QUEUE_NOTIFICATIONS',  'notifications'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache TTLs (seconds)
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'cert_stats'    => (int) env('CACHE_CERT_STATS',  300),  // 5 min
        'school_settings' => (int) env('CACHE_SCHOOL_SETTINGS', 600), // 10 min
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage cleanup thresholds
    |--------------------------------------------------------------------------
    | How many years before stored PDF files are deleted.
    | DB records are always preserved — only files are removed.
    */
    'cleanup' => [
        'report_cards_years' => (int) env('CLEANUP_REPORT_CARDS_YEARS', 2),
        'documents_years'    => (int) env('CLEANUP_DOCUMENTS_YEARS',    1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Search limits
    |--------------------------------------------------------------------------
    */
    'search' => [
        'student_limit' => (int) env('SEARCH_STUDENT_LIMIT', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Grading defaults
    |--------------------------------------------------------------------------
    | These are the system-wide fallbacks used when a school has not yet
    | configured their own grading settings. Schools override these via the
    | Grading Settings page and the values are stored in school_settings.
    */
    'grading' => [
        'pass_mark'   => 50,
        'ca_weight'   => 30,
        'exam_weight' => 70,

        'performance_tiers' => [
            ['min' => 75, 'label' => 'DISTINCTION', 'bg' => '#14532d', 'color' => '#fff'],
            ['min' => 65, 'label' => 'MERIT',       'bg' => '#1e40af', 'color' => '#fff'],
            ['min' => 55, 'label' => 'CREDIT',      'bg' => '#0e7490', 'color' => '#fff'],
            ['min' => 45, 'label' => 'PASS',        'bg' => '#92400e', 'color' => '#fff'],
            ['min' => 0,  'label' => 'BELOW STD',   'bg' => '#7f1d1d', 'color' => '#fff'],
        ],

        'grade_scale' => [
            ['min' => 80, 'max' => 100, 'grade' => 'A1', 'label' => 'Excellent',  'pass' => true],
            ['min' => 70, 'max' => 79,  'grade' => 'B2', 'label' => 'Very Good',  'pass' => true],
            ['min' => 65, 'max' => 69,  'grade' => 'B3', 'label' => 'Good',       'pass' => true],
            ['min' => 60, 'max' => 64,  'grade' => 'C4', 'label' => 'Credit',     'pass' => true],
            ['min' => 55, 'max' => 59,  'grade' => 'C5', 'label' => 'Credit',     'pass' => true],
            ['min' => 50, 'max' => 54,  'grade' => 'C6', 'label' => 'Credit',     'pass' => true],
            ['min' => 45, 'max' => 49,  'grade' => 'D7', 'label' => 'Pass',       'pass' => true],
            ['min' => 40, 'max' => 44,  'grade' => 'E8', 'label' => 'Pass',       'pass' => true],
            ['min' => 0,  'max' => 39,  'grade' => 'F9', 'label' => 'Fail',       'pass' => false],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document defaults
    |--------------------------------------------------------------------------
    | Fallback values used on PDFs when a school has not set their own.
    */
    /*
    |--------------------------------------------------------------------------
    | Timetable defaults
    |--------------------------------------------------------------------------
    */
    'timetable' => [
        'days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
        'max_teacher_periods_per_class_per_day' => 2,
        'max_consecutive_periods' => 4,
    ],

    'documents' => [
        'currency'           => 'GHS',
        'pdf_system_name'    => 'School ERP',
        'report_card_title'  => 'STUDENT TERMINAL REPORT',
        'transcript_title'   => 'ACADEMIC TRANSCRIPT',
        'certificate_title'  => 'LEAVING CERTIFICATE',
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS — valid placeholder tokens
    |--------------------------------------------------------------------------
    | Any placeholder NOT in this list will cause a validation error
    | before the SMS is dispatched.
    */
    'sms' => [
        'grade_reminder_placeholders' => [
            '{name}', '{count}', '{subjects}', '{deadline}', '{school}', '{term}',
        ],
    ],

];
