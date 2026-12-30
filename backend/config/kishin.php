<?php

return [
    'catalog_only' => env('KISHIN_SITE_MODE', 'ordering') === 'exhibition',
    'staff_password_hash' => env('KISHIN_STAFF_PASSWORD_HASH'),
];
