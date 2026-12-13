<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Warehouse / Dispatch Origin (BINUS Kampus Anggrek)
    |--------------------------------------------------------------------------
    */
    'origin' => [
        'name' => 'BINUS Kampus Anggrek',
        'street' => 'Jl. Kebon Jeruk Raya No. 27, Kec. Kebon Jeruk',
        'city' => 'Kota Jakarta Barat',
        'province' => 'DKI Jakarta',
        'postal_code' => '11530',
        'city_external_id' => '31.73',
    ],

    'default_item_weight_grams' => 250,
    'min_billable_kg' => 1,

    /*
    |--------------------------------------------------------------------------
    | Supported Couriers & Coverage Policy
    |--------------------------------------------------------------------------
    */
    'couriers' => [
        'JNE' => [
            'label' => 'JNE',
            'jabodetabek_only' => false,
        ],
        'J&T' => [
            'label' => 'J&T Express',
            'jabodetabek_only' => false,
        ],
        'GrabExpress' => [
            'label' => 'GrabExpress',
            'jabodetabek_only' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Zone Lookup Rules (Origin = BINUS Kampus Anggrek, Kebon Jeruk, 31.73)
    |--------------------------------------------------------------------------
    */
    'zone_0_match' => [
        'city_external_id' => '31.73',
        'postal_codes' => ['11530', '11480', '11510', '11520', '11540', '11550', '11560'],
        'districts' => ['kebon jeruk', 'kemanggisan', 'palmerah'],
    ],

    // Mainland DKI Jakarta (Kepulauan Seribu 31.01 excluded -> mapped to Zone 3)
    'zone_1_city_external_ids' => ['31.71', '31.72', '31.73', '31.74', '31.75'],

    // Bodetabek cities/regencies matching RegionSeeder BPS external_ids
    'zone_2_city_external_ids' => [
        '32.01', // Kab. Bogor
        '32.16', // Kab. Bekasi
        '32.71', // Kota Bogor
        '32.75', // Kota Bekasi
        '32.76', // Kota Depok
        '36.03', // Kab. Tangerang
        '36.71', // Kota Tangerang
        '36.74', // Kota Tangerang Selatan
    ],

    'zone_2_city_names' => [
        'tangerang',
        'tangerang selatan',
        'depok',
        'bekasi',
        'bogor',
    ],

    'excluded_jabodetabek_city_external_ids' => ['31.01'],

    // BPS 2-digit province external_id mapping for Zones 3–7
    'province_zones' => [
        // Zone 3: Banten & Jawa Barat (outside Bodetabek)
        '32' => 3,
        '36' => 3,
        // Zone 4: Central Java, DI Yogyakarta, East Java
        '33' => 4,
        '34' => 4,
        '35' => 4,
        // Zone 5: Sumatra & Bali
        '11' => 5,
        '12' => 5,
        '13' => 5,
        '14' => 5,
        '15' => 5,
        '16' => 5,
        '17' => 5,
        '18' => 5,
        '19' => 5,
        '21' => 5,
        '51' => 5,
        // Zone 6: Kalimantan, Sulawesi, NTB & NTT
        '52' => 6,
        '53' => 6,
        '61' => 6,
        '62' => 6,
        '63' => 6,
        '64' => 6,
        '65' => 6,
        '71' => 6,
        '72' => 6,
        '73' => 6,
        '74' => 6,
        '75' => 6,
        '76' => 6,
        // Zone 7: Maluku & Papua
        '81' => 7,
        '82' => 7,
        '91' => 7,
        '92' => 7,
        '93' => 7,
        '94' => 7,
        '95' => 7,
        '96' => 7,
    ],

    'province_name_zones' => [
        'jawa barat' => 3,
        'banten' => 3,
        'jawa tengah' => 4,
        'di yogyakarta' => 4,
        'jawa timur' => 4,
        'aceh' => 5,
        'sumatera utara' => 5,
        'sumatera barat' => 5,
        'riau' => 5,
        'jambi' => 5,
        'sumatera selatan' => 5,
        'bengkulu' => 5,
        'lampung' => 5,
        'kepulauan bangka belitung' => 5,
        'kepulauan riau' => 5,
        'bali' => 5,
        'nusa tenggara barat' => 6,
        'nusa tenggara timur' => 6,
        'kalimantan barat' => 6,
        'kalimantan tengah' => 6,
        'kalimantan selatan' => 6,
        'kalimantan timur' => 6,
        'kalimantan utara' => 6,
        'sulawesi utara' => 6,
        'sulawesi tengah' => 6,
        'sulawesi selatan' => 6,
        'sulawesi tenggara' => 6,
        'gorontalo' => 6,
        'sulawesi barat' => 6,
        'maluku' => 7,
        'maluku utara' => 7,
        'papua' => 7,
        'papua barat' => 7,
        'papua selatan' => 7,
        'papua tengah' => 7,
        'papua pegunungan' => 7,
        'papua barat daya' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | 8-Zone Distance Rate Matrix (IDR)
    | Total shipping cost = base + max(0, billable_kg - 1) * per_kg
    |--------------------------------------------------------------------------
    */
    'zones' => [
        0 => [
            'code' => 'zone_0',
            'jabodetabek' => true,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 9000, 'per_kg' => 9000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'YES' => ['base' => 16000, 'per_kg' => 14000, 'eta_en' => '1 day', 'eta_id' => '1 hari'],
                    'Same Day' => ['base' => 18000, 'per_kg' => 10000, 'eta_en' => 'Today (4–8 hrs)', 'eta_id' => 'Hari ini (4–8 jam)'],
                ],
                'J&T' => [
                    'REG' => ['base' => 9000, 'per_kg' => 9000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'Same Day' => ['base' => 17000, 'per_kg' => 10000, 'eta_en' => 'Today (4–8 hrs)', 'eta_id' => 'Hari ini (4–8 jam)'],
                ],
                'GrabExpress' => [
                    'Same Day' => ['base' => 12000, 'per_kg' => 5000, 'eta_en' => 'Today (3–6 hrs)', 'eta_id' => 'Hari ini (3–6 jam)'],
                    'Instant' => ['base' => 18000, 'per_kg' => 6000, 'eta_en' => '1–2 hrs', 'eta_id' => '1–2 jam'],
                ],
            ],
        ],
        1 => [
            'code' => 'zone_1',
            'jabodetabek' => true,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 10000, 'per_kg' => 10000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'YES' => ['base' => 18000, 'per_kg' => 16000, 'eta_en' => '1 day', 'eta_id' => '1 hari'],
                    'Same Day' => ['base' => 22000, 'per_kg' => 12000, 'eta_en' => 'Today (4–8 hrs)', 'eta_id' => 'Hari ini (4–8 jam)'],
                ],
                'J&T' => [
                    'REG' => ['base' => 10000, 'per_kg' => 10000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'Same Day' => ['base' => 20000, 'per_kg' => 12000, 'eta_en' => 'Today (4–8 hrs)', 'eta_id' => 'Hari ini (4–8 jam)'],
                ],
                'GrabExpress' => [
                    'Same Day' => ['base' => 16000, 'per_kg' => 6000, 'eta_en' => 'Today (3–6 hrs)', 'eta_id' => 'Hari ini (3–6 jam)'],
                    'Instant' => ['base' => 26000, 'per_kg' => 8000, 'eta_en' => '1–3 hrs', 'eta_id' => '1–3 jam'],
                ],
            ],
        ],
        2 => [
            'code' => 'zone_2',
            'jabodetabek' => true,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 12000, 'per_kg' => 12000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'YES' => ['base' => 22000, 'per_kg' => 18000, 'eta_en' => '1 day', 'eta_id' => '1 hari'],
                    'Same Day' => ['base' => 26000, 'per_kg' => 14000, 'eta_en' => 'Today (5–8 hrs)', 'eta_id' => 'Hari ini (5–8 jam)'],
                ],
                'J&T' => [
                    'REG' => ['base' => 12000, 'per_kg' => 12000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                    'Same Day' => ['base' => 25000, 'per_kg' => 14000, 'eta_en' => 'Today (5–8 hrs)', 'eta_id' => 'Hari ini (5–8 jam)'],
                ],
                'GrabExpress' => [
                    'Same Day' => ['base' => 24000, 'per_kg' => 8000, 'eta_en' => 'Today (4–8 hrs)', 'eta_id' => 'Hari ini (4–8 jam)'],
                    'Instant' => ['base' => 38000, 'per_kg' => 10000, 'eta_en' => '2–3 hrs', 'eta_id' => '2–3 jam'],
                ],
            ],
        ],
        3 => [
            'code' => 'zone_3',
            'jabodetabek' => false,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 15000, 'per_kg' => 15000, 'eta_en' => '2–3 days', 'eta_id' => '2–3 hari'],
                    'YES' => ['base' => 28000, 'per_kg' => 25000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                ],
                'J&T' => [
                    'REG' => ['base' => 15000, 'per_kg' => 14000, 'eta_en' => '2–3 days', 'eta_id' => '2–3 hari'],
                ],
            ],
        ],
        4 => [
            'code' => 'zone_4',
            'jabodetabek' => false,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 22000, 'per_kg' => 20000, 'eta_en' => '2–4 days', 'eta_id' => '2–4 hari'],
                    'YES' => ['base' => 38000, 'per_kg' => 34000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                ],
                'J&T' => [
                    'REG' => ['base' => 21000, 'per_kg' => 19000, 'eta_en' => '2–4 days', 'eta_id' => '2–4 hari'],
                ],
            ],
        ],
        5 => [
            'code' => 'zone_5',
            'jabodetabek' => false,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 32000, 'per_kg' => 30000, 'eta_en' => '3–5 days', 'eta_id' => '3–5 hari'],
                    'YES' => ['base' => 52000, 'per_kg' => 46000, 'eta_en' => '1–2 days', 'eta_id' => '1–2 hari'],
                ],
                'J&T' => [
                    'REG' => ['base' => 30000, 'per_kg' => 28000, 'eta_en' => '3–5 days', 'eta_id' => '3–5 hari'],
                ],
            ],
        ],
        6 => [
            'code' => 'zone_6',
            'jabodetabek' => false,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 44000, 'per_kg' => 40000, 'eta_en' => '4–6 days', 'eta_id' => '4–6 hari'],
                ],
                'J&T' => [
                    'REG' => ['base' => 42000, 'per_kg' => 38000, 'eta_en' => '4–6 days', 'eta_id' => '4–6 hari'],
                ],
            ],
        ],
        7 => [
            'code' => 'zone_7',
            'jabodetabek' => false,
            'rates' => [
                'JNE' => [
                    'REG' => ['base' => 68000, 'per_kg' => 62000, 'eta_en' => '5–8 days', 'eta_id' => '5–8 hari'],
                ],
                'J&T' => [
                    'REG' => ['base' => 65000, 'per_kg' => 60000, 'eta_en' => '5–8 days', 'eta_id' => '5–8 hari'],
                ],
            ],
        ],
    ],
];
