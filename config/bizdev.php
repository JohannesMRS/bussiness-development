<?php

return [
    'admin_whatsapp' => env('BIZDEV_ADMIN_WHATSAPP') ?: '6280000000000',
    'is_demo_contact' => env('BIZDEV_ADMIN_WHATSAPP') === null
        || env('BIZDEV_ADMIN_WHATSAPP') === ''
        || env('BIZDEV_ADMIN_WHATSAPP') === '6280000000000',
];
