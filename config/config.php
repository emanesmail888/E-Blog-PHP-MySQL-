<?php
/**
 * Application configuration.
 *
 * Every value can be overridden with an environment variable, so the same
 * code runs on XAMPP (defaults below) and on a real server without editing
 * this file.
 */

declare(strict_types=1);

return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'blog',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'name'         => ['ar' => 'إي بلوج', 'en' => 'E-Blog'],
        'tagline'      => [
            'ar' => 'مقالات وأخبار تستحق القراءة',
            'en' => 'Stories and news worth reading',
        ],
        // Leave empty to detect automatically (e.g. "/blog" under htdocs).
        'base_url'     => getenv('APP_BASE_URL') ?: '',
        'default_lang' => 'ar',
        'languages'    => ['ar', 'en'],
        'timezone'     => 'Africa/Cairo',
        // Show full error details. Keep FALSE on a live server.
        'debug'        => (bool) getenv('APP_DEBUG'),
    ],

    'contact' => [
        'email'   => 'info@example.com',
        'phone'   => '+20 100 345 7623',
        'address' => ['ar' => 'شربين، الدقهلية، مصر', 'en' => 'Sherbin, Dakahlia, Egypt'],
    ],

    'blog' => [
        'posts_per_page'    => 6,
        'comments_per_page' => 10,
        // TRUE = comments wait for an admin to approve them.
        'moderate_comments' => false,
    ],

    'uploads' => [
        'max_bytes'    => 4 * 1024 * 1024,   // 4 MB
        'post_width'   => 1600,              // covers are resized to this width
        'avatar_size'  => 320,               // avatars are cropped to a square
        'webp_quality' => 82,
    ],

    'security' => [
        'max_login_attempts' => 5,
        'lockout_minutes'    => 10,
    ],
];
