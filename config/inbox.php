<?php

return [
    // Kopīgā pastkaste, uz kuru lietotāji pārsūta apstiprinājumus
    'address' => env('INBOX_ADDRESS', 'oopprojekts@gmail.com'),

    // Savienojums ar šo pastkasti (pēc noklusējuma tas pats Gmail, no kura sūta e-pastus)
    'imap' => [
        'host' => env('INBOX_IMAP_HOST', 'imap.gmail.com'),
        'port' => (int) env('INBOX_IMAP_PORT', 993),
        'username' => env('INBOX_IMAP_USERNAME', env('MAIL_USERNAME')),
        'password' => env('INBOX_IMAP_PASSWORD', env('MAIL_PASSWORD')),
        'validate_cert' => (bool) env('INBOX_IMAP_VALIDATE_CERT', true),
    ],

    // Mape, uz kuru pārvieto apstrādātos e-pastus
    'trash_folder' => env('INBOX_TRASH_FOLDER', '[Gmail]/Trash'),
];