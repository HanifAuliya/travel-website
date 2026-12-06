<?php

return [
    // Akun admin geng (halaman /admin). Dibuat/diperbarui oleh AdminSeeder,
    // atau atur ulang kapan saja dengan: php artisan kita:admin
    'admin_email' => env('ADMIN_EMAIL', 'admin@kita-kita.test'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
