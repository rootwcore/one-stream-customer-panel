<?php

return [
    'app' => [
        'name' => '1-Stream Customer Panel',

        // Customer panel URL. Leave empty for automatic detection.
        // Example: https://yourdomain.com/customer-panel
        'base_url' => '',

        // Timezone used for date and time display.
        'timezone' => 'Europe/Istanbul',

        'debug' => false,
        'session_name' => 'onestream_customer_panel',

        // Short text shown inside the header logo mark.
        'logo_text' => '1S',
    ],

    'one_stream' => [
        // 1-Stream panel URL. Include the port if your panel uses one.
        // Examples: https://panel.example.com:8080 or http://123.123.123.123:8080
        'base_url' => 'https://your-1stream-panel.com:port',

        // 1-Stream B2C Player API root from the supplied documentation.
        'api_root' => 'play/b2c/v1',

        // Use true for valid SSL. Use false only for HTTP or self-signed SSL panels.
        'verify_ssl' => true,

        'timeout' => 15,
    ],

    'contact' => [
        // Contact menu item. Value can be an email address, Telegram link, WhatsApp link or support URL.
        'enabled' => true,
        'label' => 'Contact',
        'type' => 'auto',
        'value' => 'support@example.com',
    ],

    'security' => [
        // Customer login rate limit rules.
        'login_max_attempts' => 6,
        'login_decay_minutes' => 10,
    ],

    'features' => [
        'show_raw_api_errors' => false,
        'show_xml_epg_url' => false,
    ],
];
