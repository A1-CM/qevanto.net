<?php

return [
    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('QEVANTO_ADMIN_EMAILS', '')),
    ))),
];
