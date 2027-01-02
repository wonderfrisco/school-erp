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
    /*
    | Scheduled messages to parents and guardians (attendance alerts and
    | digests, library and fee reminders, birthdays, PTA meeting and
    | instalment reminders, election reminders). Off unless
    | SCHEDULED_PARENT_MESSAGES=true; staff can still send messages by hand.
    */
    'scheduler' => [
        'message_parents' => (bool) env('SCHEDULED_PARENT_MESSAGES', false),
    ],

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

        /*
         | Assessment components. When 'components_enabled' is true, teachers
         | enter each part (raw mark out of 'out_of') and the system scales it
         | to 'weight' points. CA parts add up to the class score, exam parts
         | to the exam score. Schools can change these under Settings → Grading.
         */
        'components_enabled' => true,
        'components' => [
            ['key' => 'class_assessment', 'label' => 'Individual Class Assessments', 'short' => 'Class Ass.',  'part' => 'ca',   'out_of' => 100, 'weight' => 7.5],
            ['key' => 'mid_sem',          'label' => 'Mid-Sem',                      'short' => 'Mid-Sem',     'part' => 'ca',   'out_of' => 100, 'weight' => 7.5],
            ['key' => 'practical',        'label' => 'Practical / Portfolio / Performance (Individual)', 'short' => 'Practical', 'part' => 'ca', 'out_of' => 100, 'weight' => 7.5],
            ['key' => 'group_project',    'label' => 'Group Projects, Research, Case Studies, Lab work, Presentations (Out of Class)', 'short' => 'Group Proj.', 'part' => 'ca', 'out_of' => 100, 'weight' => 7.5],
            ['key' => 'termly_exam',      'label' => 'Supervised Individual Termly', 'short' => 'Termly Exam', 'part' => 'exam', 'out_of' => 100, 'weight' => 70],
        ],

        // Students failing this many subjects (or more) are flagged "at risk".
        'at_risk_fail_count' => 3,
        // ...or whose average fell by at least this many points since last term.
        'at_risk_drop_points' => 10,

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

    /*
    |--------------------------------------------------------------------------
    | Alumni profiles
    |--------------------------------------------------------------------------
    | Fixed lists so career and education data can be counted and charted.
    */
    'alumni' => [
        // Estimated cost of one SMS part (GHS), for campaign cost estimates. Schools can override it.
        'sms_price' => 0.03,

        // Ready-made campaign messages; staff edit before sending.
        'sms_templates' => [
            'Homecoming'      => 'Dear old student, our homecoming is on [DATE] at the school. Come and reconnect with your year group! ',
            'AGM notice'      => 'Notice: The association AGM takes place on [DATE] at [VENUE]. All members are invited.',
            'Dues reminder'   => 'Reminder: association dues for this year are now due. You can pay on the alumni portal. Thank you!',
            'Fundraising'     => 'Help us give back! Support our latest school project on the alumni portal. Every gift counts.',
            'Condolence'      => 'With deep sorrow we announce the passing of [NAME], Class of [YEAR]. Funeral details: [DETAILS].',
        ],

        // Online donation limits (GHS)
        'donation_min' => 1,
        'donation_max' => 100000,

        // Suggested titles; any title can be typed in.
        'officer_positions' => [
            'President', 'Vice President', 'General Secretary', 'Assistant Secretary',
            'Treasurer', 'Financial Secretary', 'Organiser', 'Public Relations Officer',
            "Women's Commissioner", 'Year Group Leader', 'Assistant Year Group Leader',
        ],
        'industries' => [
            'Agriculture', 'Banking & Finance', 'Construction & Real Estate', 'Creative Arts & Media',
            'Education', 'Energy & Mining', 'Engineering', 'Government & Public Service', 'Healthcare',
            'Hospitality & Tourism', 'Information Technology', 'Law', 'Manufacturing', 'Military & Security',
            'NGO & Development', 'Religious Ministry', 'Retail & Trade', 'Science & Research',
            'Telecommunications', 'Transport & Logistics', 'Self-employed / Entrepreneur', 'Student', 'Other',
        ],
        'education_levels' => [
            'certificate' => 'Certificate',
            'diploma'     => 'Diploma',
            'hnd'         => 'HND',
            'bachelor'    => "Bachelor's degree",
            'master'      => "Master's degree",
            'doctorate'   => 'Doctorate (PhD)',
            'professional'=> 'Professional qualification',
            'other'       => 'Other',
        ],
        // What other alumni see once someone opts into the directory.
        'privacy_defaults' => [
            'show_phone'    => false,
            'show_email'    => false,
            'show_work'     => true,
            'show_location' => true,
            'show_photo'    => true,
        ],
        'max_education_entries' => 10,
        'photo_max_kb'          => 2048,
    ],

    /*
    |--------------------------------------------------------------------------
    | PTA meetings (schools change these under PTA → Settings)
    |--------------------------------------------------------------------------
    | quorum_percent  share of members who must be present for decisions to stand
    | quorum_base     'general_all' = General meetings count every PTA member and
    |                 other meetings count the parents invited; 'invited' = every
    |                 meeting counts only the parents invited
    */
    'pta' => [
        'quorum_percent' => 50,
        'quorum_base' => 'general_all',
        'auto_reminders' => true,
        // invitations and replies (PTA → Settings → Invitations & replies)
        'options' => [
            'show_agenda' => true,      // agenda on the parent's invitation page
            'allow_maybe' => true,      // offer "Maybe" besides Yes and No
            'show_pass' => true,        // QR entry pass and code on the invitation page
            'portal_replies' => true,   // parents can reply in the parent portal too
            'show_forecast' => true,    // expected turnout on the meeting page
            'text_added' => false,      // "text the newly added parents" ticked when changing a guest list
            'online_dues' => true,      // parents can pay PTA dues online (Paystack) in the parent portal
            'text_receipts' => true,    // text the parent a receipt when a PTA payment is recorded or paid online
        ],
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
