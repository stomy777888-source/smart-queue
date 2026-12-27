<?php

return [

    // The languages patients can choose, each written in its own way.
    // To add one: write it here, then add its texts in lang/<code>/ui.php
    'languages' => [
        'ar' => 'العربية',
        'en' => 'English',
        'ur' => 'اردو',
    ],

    // The employees' pages are in these only
    'staff_languages' => ['ar', 'en'],

    // One-click accounts on the sign-in page, and a note that the statistics are made up.
    // On your computer this is on. On a real hospital's site it must stay off.
    'demo' => env('DEMO', env('APP_ENV') === 'local'),

];
