<?php

declare(strict_types=1);

return [
    [
        'icon' => 'users',
        'name' => 'Membre',
        'description' => 'Pour organiser de temps en temps.',
        'price' => 0,
        'eventLimit' => 3,
        'pageLimit' => 0,
        'features' => ['dates', 'promo_codes', 'questions', 'team', 'boosts'],
        'eventFormat' => null,
        'standard' => true,
        'featured' => false,
    ],
    [
        'icon' => 'star',
        'name' => 'Membre Plus',
        'description' => 'Pour organiser plus souvent.',
        'price' => 500,
        'eventLimit' => 10,
        'pageLimit' => 0,
        'features' => ['dates', 'promo_codes', 'questions', 'team', 'boosts'],
        'eventFormat' => null,
        'standard' => false,
        'featured' => false,
    ],
    [
        'icon' => 'chart-column',
        'name' => 'Organisateur Plus',
        'description' => 'Pour suivre et faire grandir votre audience.',
        'price' => 1500,
        'eventLimit' => 20,
        'pageLimit' => 1,
        'features' => ['statistics', 'dates', 'promo_codes', 'questions', 'team', 'boosts'],
        'eventFormat' => null,
        'standard' => false,
        'featured' => true,
    ],
    [
        'icon' => 'crown',
        'name' => 'Organisateur Premium',
        'description' => 'Pour les professionnels, sans limite.',
        'price' => 3000,
        'eventLimit' => null,
        'pageLimit' => 10,
        'features' => ['statistics', 'dates', 'promo_codes', 'questions', 'team', 'boosts'],
        'eventFormat' => 'large',
        'standard' => false,
        'featured' => false,
    ],
];
