<?php

declare(strict_types=1);

return [
    'name' => 'ToApp',
    'locale' => 'fr',
    'currency' => 'EUR',
    'role' => [
        'name' => 'ROOT',
        'description' => 'Accès à toute l’administration, y compris les rôles et les comptes de l’équipe.',
        'color' => '#4f46e5',
        'icon' => 'shield-check',
    ],
    'pages' => [
        'about' => ['Qui sommes-nous ?', ''],
        'legal-notice' => ['Mentions légales', 'Qui édite et qui héberge ce site.'],
        'terms' => ['Conditions générales d’utilisation', 'Les règles à suivre pour utiliser le site.'],
        'sales-terms' => ['Conditions générales de vente', 'Les règles de la boutique, des Tikos et des billets.'],
        'privacy' => ['Politique de confidentialité', 'Les données que nous utilisons, pourquoi, et vos droits.'],
        'cookies' => ['Gestion des cookies', 'Les cookies utilisés par le site et comment les supprimer.'],
    ],
];
