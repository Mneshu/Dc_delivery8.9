<?php

return [
    'plans' => [
        [
            'id' => 1,
            'name' => 'Basic Plan',
            'price' => 29.99,
            'interval' => 'monthly',
            'features' => [
                'Up to 100 orders/month',
                'Basic support',
                'Standard listing'
            ],
            'recommended' => false
        ],
        [
            'id' => 2,
            'name' => 'Professional Plan',
            'price' => 49.99,
            'interval' => 'monthly',
            'features' => [
                'Up to 500 orders/month',
                'Priority support',
                'Featured listing',
                'Advanced analytics'
            ],
            'recommended' => true
        ],
        [
            'id' => 3,
            'name' => 'Enterprise Plan',
            'price' => 99.99,
            'interval' => 'monthly',
            'features' => [
                'Unlimited orders',
                '24/7 support',
                'Premium listing',
                'Custom branding',
                'API access'
            ],
            'recommended' => false
        ]
    ]
];