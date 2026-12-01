<?php
/**
 * Default configuration. The app runs with these values out of the box.
 *
 * To change anything, create app/config/config.php containing ONLY what differs, e.g.
 *
 *   <?php return ['db' => ['pass' => 'secret']];
 *
 * config.php is merged over these defaults and is gitignored — never commit real credentials.
 */
return [
    'app' => [
        'name'      => 'Nexinvent CRM',
        'env'       => 'local',          // local | production
        'debug'     => true,             // show detailed errors (false in production)
        'url'       => null,             // null = auto-detect. e.g. 'https://crm.nexinvent.co.ke'
        'timezone'  => 'Africa/Nairobi',
        'demo_mode' => true,             // shows demo logins, protects demo accounts, allows nightly reset
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'crm',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        // 'log'  = write emails to storage/logs/mail/*.html (default for local development)
        // 'smtp' = send through an SMTP server (Mailpit locally, or your cPanel mailbox)
        'driver'       => 'log',
        'from_address' => 'crm@nexinvent.test',
        'from_name'    => 'Nexinvent CRM',
        'smtp' => [
            'host'       => '127.0.0.1',   // Mailpit: 127.0.0.1 · cPanel: mail.yourdomain.co.ke
            'port'       => 1025,          // Mailpit: 1025 · cPanel: 465 (ssl) or 587 (tls)
            'username'   => '',
            'password'   => '',
            'encryption' => '',            // '' | 'ssl' | 'tls'
        ],
    ],
];
