<?php

return [
    // Share of each completed fare kept by AlToque.
    'commission_percent' => (float) env('ALTOQUE_COMMISSION_PERCENT', 8),
    // Share of the fare paid to the driver whose book client the ride belongs to, when another driver completes it.
    'referral_commission_percent' => (float) env('ALTOQUE_REFERRAL_COMMISSION_PERCENT', 10),
    'free_commission_driver_limit' => (int) env('ALTOQUE_FREE_COMMISSION_DRIVER_LIMIT', 100),
    'free_commission_days' => (int) env('ALTOQUE_FREE_COMMISSION_DAYS', 30),
];
