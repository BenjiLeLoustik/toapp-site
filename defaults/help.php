<?php

declare(strict_types=1);

return [
    [
        'icon' => 'ticket',
        'name' => 'Billets et réservations',
        'description' => 'Réserver, retrouver un billet, modifier ou annuler.',
        'articles' => [
            [
                'icon' => 'ticket',
                'featured' => true,
                'title' => 'Réserver une place',
                'excerpt' => 'Choisissez un évènement, ajoutez les participants et validez.',
                'content' => <<<'MARKDOWN'
                    1. Ouvrez la page de l’évènement et appuyez sur le bouton de réservation.
                    2. Renseignez chaque participant, puis choisissez les tarifs et les options.
                    3. Validez. Vos billets sont dans « Mes tickets ».

                    Certains évènements demandent l’accord de l’organisateur. Votre demande reste alors en attente jusqu’à sa réponse, et vous êtes prévenu dès qu’il l’a traitée.
                    MARKDOWN,
            ],
            [
                'icon' => 'qr-code',
                'featured' => true,
                'title' => 'Retrouver mon billet',
                'excerpt' => 'Vos billets et leurs QR codes sont dans « Mes tickets ».',
                'content' => <<<'MARKDOWN'
                    Ouvrez le menu de votre compte, puis « Mes tickets ». Chaque participant a son propre QR code, à présenter à l’entrée.

                    Chaque participant reçoit aussi son billet par e-mail. Pensez à regarder dans les courriers indésirables.
                    MARKDOWN,
            ],
            [
                'icon' => 'undo-2',
                'featured' => true,
                'title' => 'Annuler une réservation',
                'excerpt' => 'Annulez depuis « Mes tickets », tant que l’annulation est possible.',
                'content' => <<<'MARKDOWN'
                    1. Ouvrez « Mes tickets ».
                    2. Choisissez la réservation, puis « Annuler la réservation ».

                    Si vous avez payé en Tikos, le montant remboursé est affiché avant la validation. Il revient sur votre portefeuille.

                    Pour un billet réglé sur place, voyez directement avec l’organisateur.
                    MARKDOWN,
            ],
            [
                'icon' => 'user-plus',
                'title' => 'Donner mon billet à une autre personne',
                'excerpt' => 'Changez le nom et l’e-mail du participant.',
                'content' => <<<'MARKDOWN'
                    Ouvrez la réservation dans « Mes tickets », puis modifiez le participant.

                    Si vous changez l’adresse e-mail, un nouveau billet est envoyé et l’ancien QR code n’est plus valable.
                    MARKDOWN,
            ],
            [
                'icon' => 'calendar-x',
                'title' => 'Mon évènement est annulé',
                'excerpt' => 'Vous êtes prévenu et remboursé si vous avez payé en Tikos.',
                'content' => <<<'MARKDOWN'
                    Quand un évènement est annulé, toutes les personnes qui ont réservé sont prévenues.

                    - **Payé en Tikos** : vos Tikos reviennent sur votre portefeuille.
                    - **À régler sur place** : demandez le remboursement à l’organisateur si vous avez déjà payé.
                    MARKDOWN,
            ],
        ],
    ],
    [
        'icon' => 'coins',
        'name' => 'Tikos et paiements',
        'description' => 'Acheter des Tikos, suivre son solde, retirer ses gains.',
        'articles' => [
            [
                'icon' => 'coins',
                'featured' => true,
                'title' => 'À quoi servent les Tikos ?',
                'excerpt' => 'Le Tiko est la monnaie du site. 1 Tiko vaut 1 €.',
                'content' => <<<'MARKDOWN'
                    Les Tikos servent à payer des billets en ligne, des articles de la boutique et la mise en avant d’un évènement.

                    Ils sont personnels et ne peuvent pas être envoyés à un autre membre.
                    MARKDOWN,
            ],
            [
                'icon' => 'credit-card',
                'title' => 'Acheter des Tikos',
                'excerpt' => 'Choisissez un pack et payez par carte.',
                'content' => <<<'MARKDOWN'
                    1. Appuyez sur votre solde en haut du site, ou ouvrez « Mon portefeuille ».
                    2. Choisissez un pack.
                    3. Payez par carte sur la page sécurisée de Stripe.

                    Les Tikos arrivent dès que le paiement est confirmé. Nous ne voyons jamais votre numéro de carte.
                    MARKDOWN,
            ],
            [
                'icon' => 'landmark',
                'title' => 'Retirer mes gains',
                'excerpt' => 'Les Tikos gagnés avec vos évènements peuvent être versés sur votre compte bancaire.',
                'content' => <<<'MARKDOWN'
                    Ouvrez « Mon portefeuille », puis la page de retrait. Ajoutez votre compte bancaire chez Stripe et choisissez le montant.

                    Seuls les Tikos gagnés avec vos évènements peuvent être retirés, après un délai d’attente. Ceux que vous avez achetés, reçus en cadeau ou en remboursement s’utilisent sur le site.

                    L’équipe vérifie chaque demande avant l’envoi.
                    MARKDOWN,
            ],
        ],
    ],
    [
        'icon' => 'calendar-plus',
        'name' => 'Organiser un évènement',
        'description' => 'Créer, partager et gérer vos évènements.',
        'articles' => [
            [
                'icon' => 'calendar-plus',
                'featured' => true,
                'title' => 'Créer un évènement',
                'excerpt' => 'Quelques étapes, modifiables après la publication.',
                'content' => <<<'MARKDOWN'
                    Ouvrez le menu de votre compte, puis « Créer un évènement ». Suivez les étapes et publiez.

                    Retrouvez ensuite votre évènement dans [Mes évènements](/my-events) pour le modifier, inviter des personnes ou suivre les réservations.
                    MARKDOWN,
            ],
            [
                'icon' => 'scan-line',
                'title' => 'Contrôler les entrées',
                'excerpt' => 'Scannez les QR codes avec votre téléphone.',
                'content' => <<<'MARKDOWN'
                    Ouvrez votre évènement dans [Mes évènements](/my-events), puis le scanner. Autorisez la caméra et visez le QR code du billet.

                    Vous pouvez aussi valider une entrée à la main dans la liste des participants.
                    MARKDOWN,
            ],
            [
                'icon' => 'message-circle',
                'title' => 'Ajouter des questions et réponses',
                'excerpt' => 'Répondez d’avance aux questions des visiteurs.',
                'content' => <<<'MARKDOWN'
                    Ouvrez votre évènement dans [Mes évènements](/my-events), puis « Questions ». Choisissez une question proposée ou écrivez la vôtre, et ajoutez la réponse.

                    Vous pouvez faire la même chose pour un établissement ou un service, depuis vos paramètres.
                    MARKDOWN,
            ],
            [
                'icon' => 'chart-column',
                'title' => 'Suivre mes statistiques',
                'excerpt' => 'Vues, réservations, favoris et partages.',
                'content' => <<<'MARKDOWN'
                    Ouvrez le menu de votre compte, puis [Mes statistiques](/statistics). Choisissez une période, ou une page pour voir son détail.
                    MARKDOWN,
            ],
        ],
    ],
    [
        'icon' => 'search',
        'name' => 'Trouver un évènement',
        'description' => 'Recherche, carte et alertes.',
        'articles' => [
            [
                'icon' => 'map',
                'title' => 'Chercher sur la carte',
                'excerpt' => 'La page Découvrir affiche les évènements autour de vous.',
                'content' => <<<'MARKDOWN'
                    Ouvrez [Découvrir](/discover). Déplacez la carte pour changer de zone, puis touchez un rond pour voir l’évènement.

                    Quand plusieurs évènements sont proches, ils sont regroupés. Zoomez pour les séparer.
                    MARKDOWN,
            ],
            [
                'icon' => 'bell',
                'featured' => true,
                'title' => 'Créer une alerte',
                'excerpt' => 'Soyez prévenu quand un évènement vous correspond.',
                'content' => <<<'MARKDOWN'
                    Ouvrez [vos alertes](/settings/alerts) et choisissez ce qui vous intéresse : le type d’évènement, la distance, les jours ou le prix.

                    Vous pouvez mettre une alerte en pause ou la supprimer à tout moment.
                    MARKDOWN,
            ],
        ],
    ],
    [
        'icon' => 'package',
        'name' => 'Boutique et livraison',
        'description' => 'Commander, suivre et annuler une commande.',
        'articles' => [
            [
                'icon' => 'truck',
                'title' => 'Livraison et suivi de commande',
                'excerpt' => 'Le prix dépend de votre adresse et du poids du colis.',
                'content' => <<<'MARKDOWN'
                    Les pays livrés, les délais et les prix sont sur la [page Livraison](/delivery). Le prix exact est affiché avant de payer.

                    Suivez votre commande dans le menu de votre compte, puis « Mes commandes ».
                    MARKDOWN,
            ],
            [
                'icon' => 'undo-2',
                'title' => 'Annuler ou retourner une commande',
                'excerpt' => 'L’annulation est gratuite tant que la préparation n’a pas commencé.',
                'content' => <<<'MARKDOWN'
                    **Avant la préparation** : ouvrez « Mes commandes » et annulez. Vos Tikos vous sont rendus aussitôt.

                    **Après la réception** : vous avez 14 jours pour changer d’avis. [Écrivez-nous](/contact) avec le numéro de votre commande.

                    Le détail est dans les [conditions de vente](/sales-terms).
                    MARKDOWN,
            ],
        ],
    ],
];
