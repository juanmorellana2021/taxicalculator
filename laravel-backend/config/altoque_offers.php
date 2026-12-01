<?php

return [
    // Driver offers the passenger sees at once; the rest wait in a queue.
    'visible_driver_offers' => 3,

    // Maximum pending driver offers per ride.
    'queue_limit' => 10,

    // Counter-offers allowed per side (passenger or each driver) per ride.
    'max_rounds_per_side' => 3,

    // Allowed driver offer range, as a percent of the suggested fare. Passenger offers are not limited.
    'min_percent' => 80,
    'max_percent' => 150,

    'expires_minutes' => 2,
];
