<?php

return [
    'magic_link_ttl_hours' => (int) env('CUSTOMER_MAGIC_LINK_TTL_HOURS', 24),
    'sanctum_ttl_hours' => (int) env('CUSTOMER_SANCTUM_TTL_HOURS', 24),
    'sanctum_slide_hours' => (int) env('CUSTOMER_SANCTUM_SLIDE_HOURS', 6),
    'sanctum_hard_max_days' => (int) env('CUSTOMER_SANCTUM_HARD_MAX_DAYS', 7),
    'token_ability' => 'customer',
];
