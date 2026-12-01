<?php

return [
    'ride_xp_per_stop' => 10,
    // 1 coin = 100 XP. Level 1 = 10 coins, then 1 more coin per level.
    'level_unlock_xp' => [1 => 1000, 2 => 1100, 3 => 1200, 4 => 1300],
    'level_xp_multiplier' => [1 => 1, 2 => 2, 3 => 3, 4 => 4],
    'boards' => [
        'taxi_hunt' => [
            'label' => 'Ruta arqueológica de Cusco',
            'is_official_tour' => false,
            'max_level' => 4,
            'levels' => [1 => 2, 2 => 3, 3 => 4, 4 => 5],
            'stops' => [
                [
                    'key' => 'qorikancha',
                    'name' => 'Qorikancha',
                    'latitude' => -13.5202622,
                    'longitude' => -71.9751405,
                    'geofence_radius_m' => 180,
                ],
                [
                    'key' => 'sacsayhuaman',
                    'name' => 'Sacsayhuamán',
                    'latitude' => -13.4833880,
                    'longitude' => -71.9717019,
                    'geofence_radius_m' => 500,
                ],
                [
                    'key' => 'qenqo',
                    'name' => 'Qenqo',
                    'latitude' => -13.5090815,
                    'longitude' => -71.9704288,
                    'geofence_radius_m' => 250,
                ],
                [
                    'key' => 'puka_pukara',
                    'name' => 'Puka Pukara',
                    'latitude' => -13.4833373,
                    'longitude' => -71.9620781,
                    'geofence_radius_m' => 250,
                ],
                [
                    'key' => 'tambomachay',
                    'name' => 'Tambomachay',
                    'latitude' => -13.4787673,
                    'longitude' => -71.9674258,
                    'geofence_radius_m' => 250,
                ],
            ],
        ],
    ],
];