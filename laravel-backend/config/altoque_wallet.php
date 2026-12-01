<?php

return [
    // Share of each completed fare kept by AlToque.
    'commission_percent' => (float) env('ALTOQUE_COMMISSION_PERCENT', 8),
    'free_commission_driver_limit' => (int) env('ALTOQUE_FREE_COMMISSION_DRIVER_LIMIT', 100),
    'free_commission_days' => (int) env('ALTOQUE_FREE_COMMISSION_DAYS', 30),
];
