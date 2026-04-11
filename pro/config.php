<?php
declare(strict_types=1);

/**
 * Dingo Pro (PHP + SQLite)
 *
 * - Set ADMIN_PASSWORD to something strong before deploying.
 * - Ensure /pro/data is writable by PHP.
 */

return [
    'site' => [
        'name' => 'Dingo House',
        'tagline' => 'Boutique hotel & kitchen',
        'city' => 'Pune, IN',
        'phone' => '+91 90000 00000',
        'email' => 'hello@dingohouse.example',
        'address' => '15 Riverside Walk, Pune, Maharashtra',
    ],
    'admin' => [
        // Change this.
        'password' => 'admin123',
        // Cookie settings for admin session.
        'cookie_name' => 'dingo_admin',
        'session_ttl_seconds' => 60 * 60 * 8,
    ],
    'db' => [
        'path' => __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'site.sqlite',
    ],
];

