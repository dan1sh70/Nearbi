<?php

return [
    'discovery' => [
        'default_radius_km' => (float) env('NEARBI_DEFAULT_RADIUS_KM', 5),
        'max_radius_km' => (float) env('NEARBI_MAX_RADIUS_KM', 100),
    ],
    'barcode' => [
        'barcodelookup_key' => env('BARCODELOOKUP_API_KEY'),
        'category_keywords' => [
            'groceries-staples' => ['food', 'snack', 'spread', 'chocolate', 'biscuit', 'cookie', 'noodle', 'rice', 'flour', 'oil', 'butter', 'dairy', 'milk', 'cheese', 'spice', 'breakfast', 'cereal', 'sauce'],
            'beverages' => ['beverage', 'drink', 'juice', 'coffee', 'tea', 'soda', 'water', 'cola'],
            'personal-care' => ['beauty', 'cosmetic', 'shampoo', 'soap', 'lotion', 'cream', 'toothpaste', 'skin', 'hair', 'deodorant'],
            'pharmacy-health' => ['medicine', 'vitamin', 'supplement', 'health', 'pharma', 'bandage'],
            'household-cleaning' => ['clean', 'detergent', 'dish', 'laundry', 'household', 'disinfectant'],
            'stationery-office' => ['stationery', 'notebook', 'pen', 'paper', 'office'],
            'baby-pet-care' => ['baby', 'diaper', 'pet', 'dog', 'cat'],
        ],
    ],
    'ai' => [
        'service_url' => env('AI_SERVICE_URL', 'http://localhost:8001'),
        'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.70),
    ],
    'orders' => [
        'max_cart_quantity' => (int) env('NEARBI_MAX_CART_QUANTITY', 20),
    ],
    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
    ],
    'seed' => [
        'center_lat' => (float) env('SEED_CENTER_LAT', 12.9716),
        'center_lng' => (float) env('SEED_CENTER_LNG', 77.5946),
    ],
];
