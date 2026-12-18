<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a283aac554e6b8 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the editable pages, the contact messages, the social networks and the company information';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `contact_entry` (`type` VARCHAR(20) NOT NULL, `content` LONGTEXT NOT NULL, `sent` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `message_id` INT NOT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_B097E06C6F591B4B` ON `contact_entry` (`message_id`)');
        $this->addSql('CREATE INDEX `IDX_63962DED6E93BDB4` ON `contact_entry` (`author_id`)');
        $this->addSql('CREATE TABLE `contact_message` (`name` VARCHAR(200) NOT NULL, `email` VARCHAR(180) NOT NULL, `subject` VARCHAR(20) NOT NULL, `message` LONGTEXT NOT NULL, `status` VARCHAR(20) NOT NULL, `source_hash` VARCHAR(64) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_405FD17C7E142F8A` ON `contact_message` (`status`)');
        $this->addSql('CREATE INDEX `IDX_E493910DA3C0DF57` ON `contact_message` (`email`)');
        $this->addSql('CREATE INDEX `IDX_E4A9692811562240` ON `contact_message` (`source_hash`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_06FC7B2A2D19DB56` ON `contact_message` (`user_id`)');
        $this->addSql('CREATE TABLE `website_page` (`type` VARCHAR(20) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3BB26DCB80CBD7B8` ON `website_page` (`type`)');
        $this->addSql('CREATE TABLE `website_page_translation` (`title` VARCHAR(100) NOT NULL, `description` VARCHAR(160) NOT NULL, `content` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_885DF8B490BFC3B5` ON `website_page_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `website_social_link` (`name` VARCHAR(50) NOT NULL, `url` VARCHAR(500) NOT NULL, `icon` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_D650BB51FD6DD731` ON `website_social_link` (`enabled`, `position`)');
        $this->addSql('ALTER TABLE `website_config` ADD `company_name` VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_legal_form` VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_capital` VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_siret` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_register` VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_vat` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_address` VARCHAR(300) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `company_phone` VARCHAR(30) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `publication_director` VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `host_name` VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `host_address` VARCHAR(300) DEFAULT NULL');
        $this->addSql('ALTER TABLE `website_config` ADD `host_phone` VARCHAR(30) DEFAULT NULL');
        $this->addSql("INSERT INTO `website_social_link` (`name`, `url`, `icon`, `position`, `enabled`, `created_at`) SELECT link.name, link.url, link.icon, link.position - 1, 1, NOW() FROM `website_config`, JSON_TABLE(`website_config`.`social_links`, '$[*]' COLUMNS (position FOR ORDINALITY, name VARCHAR(50) PATH '$.name', url VARCHAR(500) PATH '$.url', icon LONGTEXT PATH '$.icon')) AS link");
        $this->addSql('ALTER TABLE `website_config` DROP `social_links`');
        $this->addSql('ALTER TABLE `contact_entry` ADD CONSTRAINT `FK_B097E06C6F591B4B` FOREIGN KEY (`message_id`) REFERENCES `contact_message` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `contact_entry` ADD CONSTRAINT `FK_63962DED6E93BDB4` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `contact_message` ADD CONSTRAINT `FK_06FC7B2A2D19DB56` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `website_page_translation` ADD CONSTRAINT `FK_5BF5E2A0B594DB24` FOREIGN KEY (`translatable_id`) REFERENCES `website_page` (`id`) ON DELETE CASCADE');
        $this->addSql("UPDATE `admin_role` SET `permissions` = JSON_ARRAY_APPEND(`permissions`, '$', 'admin.social_links') WHERE JSON_CONTAINS(`permissions`, '\"admin.config\"')");

        foreach (array_keys($this->pages()) as $position => $type) {
            $this->addSql('INSERT INTO `website_page` (`type`, `position`, `enabled`, `created_at`) VALUES (?, ?, 1, NOW())', [$type, $position]);
        }

        foreach ($this->pages() as $type => $page) {
            $this->addSql("INSERT INTO `website_page_translation` (`translatable_id`, `locale`, `title`, `description`, `content`, `created_at`) SELECT `id`, 'fr', ?, ?, ?, NOW() FROM `website_page` WHERE `type` = ?", [$page['title'], $page['description'], $page['content'], $type]);
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_entry` DROP FOREIGN KEY `FK_B097E06C6F591B4B`');
        $this->addSql('ALTER TABLE `contact_entry` DROP FOREIGN KEY `FK_63962DED6E93BDB4`');
        $this->addSql('ALTER TABLE `contact_message` DROP FOREIGN KEY `FK_06FC7B2A2D19DB56`');
        $this->addSql('ALTER TABLE `website_page_translation` DROP FOREIGN KEY `FK_5BF5E2A0B594DB24`');
        $this->addSql('DROP TABLE `contact_entry`');
        $this->addSql('DROP TABLE `contact_message`');
        $this->addSql('DROP TABLE `website_page_translation`');
        $this->addSql('DROP TABLE `website_page`');
        $this->addSql("ALTER TABLE `website_config` ADD `social_links` LONGTEXT NOT NULL DEFAULT '[]'");
        $this->addSql("UPDATE `website_config` SET `social_links` = COALESCE((SELECT JSON_ARRAYAGG(JSON_OBJECT('icon', `icon`, 'name', `name`, 'url', `url`) ORDER BY `position`, `id`) FROM `website_social_link`), '[]')");
        $this->addSql('ALTER TABLE `website_config` ALTER `social_links` DROP DEFAULT');
        $this->addSql("UPDATE `admin_role` SET `permissions` = JSON_REMOVE(`permissions`, JSON_UNQUOTE(JSON_SEARCH(`permissions`, 'one', 'admin.social_links'))) WHERE JSON_CONTAINS(`permissions`, '\"admin.social_links\"')");
        $this->addSql('DROP TABLE `website_social_link`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_name`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_legal_form`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_capital`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_siret`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_register`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_vat`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_address`');
        $this->addSql('ALTER TABLE `website_config` DROP `company_phone`');
        $this->addSql('ALTER TABLE `website_config` DROP `publication_director`');
        $this->addSql('ALTER TABLE `website_config` DROP `host_name`');
        $this->addSql('ALTER TABLE `website_config` DROP `host_address`');
        $this->addSql('ALTER TABLE `website_config` DROP `host_phone`');
    }

    private function pages(): array
    {
        return [
            'about' => [
                'title' => 'Qui sommes-nous ?',
                'description' => 'Ce que nous faisons, pour qui et comment.',
                'content' => <<<'MARKDOWN'
                    ## Trouver quoi faire, ici et maintenant

                    {site} rassemble les évènements autour de vous. Choisissez une ville, une date ou une catégorie, et voyez ce qui se passe aujourd’hui ou ce soir.

                    ## De jour comme de nuit

                    - **ToDay** : les évènements qui commencent en journée, comme les marchés, les ateliers, le sport ou les expositions.
                    - **ToNight** : les évènements qui commencent en soirée, comme les concerts, les spectacles ou les fêtes.

                    Le site passe de l’un à l’autre selon l’heure. Vous pouvez aussi choisir vous-même.

                    ## Réserver et organiser

                    - **Vous participez** : réservez vos places en ligne et gardez votre billet avec vous.
                    - **Vous organisez** : publiez votre évènement, suivez les réservations et scannez les billets à l’entrée.

                    Le paiement se fait directement auprès de l’organisateur, le jour de l’évènement.

                    ## Un lieu de confiance

                    Chaque évènement peut être signalé en deux clics. Notre équipe lit chaque signalement et intervient quand c’est nécessaire.
                    MARKDOWN,
            ],
            'legal-notice' => [
                'title' => 'Mentions légales',
                'description' => 'Qui édite et qui héberge ce site.',
                'content' => <<<'MARKDOWN'
                    ## Éditeur du site

                    - Raison sociale : {company}
                    - Forme juridique : {legal_form}
                    - Capital social : {capital}
                    - SIRET : {siret}
                    - Immatriculation : {register}
                    - Numéro de TVA : {vat}
                    - Adresse : {address}
                    - Téléphone : {phone}
                    - E-mail : {email}

                    ## Directeur de la publication

                    {director}

                    ## Hébergeur

                    - Nom : {host}
                    - Adresse : {host_address}
                    - Téléphone : {host_phone}

                    ## Propriété intellectuelle

                    La marque, les textes, les images et le code de {site} sont protégés. Vous ne pouvez pas les réutiliser sans notre accord écrit.

                    Les annonces, les photos et les avis publiés par les membres restent la propriété de leurs auteurs. Certaines photos de villes viennent de Wikimedia Commons.

                    ## Signaler un contenu

                    Pour signaler un évènement, utilisez le bouton « Signaler cet évènement » sur sa page. Pour tout autre contenu, [écrivez-nous](/contact).
                    MARKDOWN,
            ],
            'terms' => [
                'title' => 'Conditions générales d’utilisation',
                'description' => 'Les règles à suivre pour utiliser le site.',
                'content' => <<<'MARKDOWN'
                    ## 1. Objet

                    Ces conditions fixent les règles d’utilisation de {site}. En créant un compte ou en réservant une place, vous les acceptez.

                    ## 2. Le service

                    {site} permet de trouver des évènements, de réserver des places et de publier ses propres évènements.

                    Nous mettons en relation des organisateurs et des participants. Nous n’organisons pas les évènements publiés par les membres.

                    ## 3. Votre compte

                    - Vous devez avoir un compte pour réserver ou pour publier un évènement.
                    - Les informations que vous donnez doivent être exactes.
                    - Votre mot de passe est personnel, ne le communiquez à personne.
                    - Vous êtes responsable de ce qui est fait depuis votre compte.

                    ## 4. Publier un évènement

                    L’organisateur s’engage à :

                    - décrire l’évènement honnêtement : date, lieu, prix et conditions d’accès ;
                    - avoir les autorisations et les assurances nécessaires ;
                    - respecter la loi, les personnes et les droits d’auteur, y compris pour les images ;
                    - prévenir les participants si l’évènement change ou est annulé ;
                    - utiliser les coordonnées des participants uniquement pour l’évènement concerné.

                    ## 5. Réserver une place

                    - Aucun paiement n’est fait sur {site}. Le prix affiché se règle auprès de l’organisateur.
                    - L’organisateur peut accepter ou refuser une réservation quand l’évènement est sur validation.
                    - Si vous ne pouvez plus venir, annulez votre réservation pour libérer la place.

                    Les remboursements et les réclamations liés à un évènement se règlent avec son organisateur.

                    ## 6. Contenus interdits

                    Il est interdit de publier un contenu illégal, trompeur, haineux, violent ou à caractère sexuel, de la publicité déguisée ou des informations personnelles sur quelqu’un sans son accord.

                    ## 7. Modération

                    Tout le monde peut signaler un évènement. Après examen, nous pouvons demander une correction, envoyer un avertissement, annuler l’évènement ou bloquer le compte.

                    Vous pouvez contester une décision en [nous écrivant](/contact).

                    ## 8. Responsabilité

                    Nous faisons notre possible pour que le site fonctionne bien, sans pouvoir garantir qu’il sera toujours disponible ni que chaque annonce est exacte.

                    L’organisateur est responsable de son évènement et de son déroulement.

                    ## 9. Données personnelles

                    Notre [politique de confidentialité](/privacy) explique comment nous utilisons vos données.

                    ## 10. Modification des conditions

                    Nous pouvons modifier ces conditions. La date de la dernière mise à jour est indiquée en haut de cette page.

                    ## 11. Droit applicable

                    Ces conditions sont soumises au droit français. En cas de désaccord, [contactez-nous](/contact) d’abord pour chercher une solution amiable.
                    MARKDOWN,
            ],
            'privacy' => [
                'title' => 'Politique de confidentialité',
                'description' => 'Les données que nous utilisons, pourquoi, et vos droits.',
                'content' => <<<'MARKDOWN'
                    ## Qui est responsable de vos données ?

                    Le responsable est l’éditeur de {site}, dont les coordonnées sont dans les [mentions légales](/legal-notice).

                    ## Les données que nous utilisons

                    | Quand | Données | Pourquoi |
                    | --- | --- | --- |
                    | Vous créez un compte | Nom, e-mail, mot de passe chiffré, et ce que vous ajoutez à votre profil | Gérer votre compte |
                    | Vous réservez | Nom et e-mail de chaque participant | Créer les billets et gérer l’entrée |
                    | Vous publiez un évènement | Contenu de l’annonce, lieu, dates | Afficher l’évènement |
                    | Vous donnez un avis | Votre avis et votre commentaire | Informer les autres membres |
                    | Vous nous écrivez ou signalez un évènement | Nom, e-mail, message | Vous répondre |
                    | Vous vous abonnez à la newsletter | E-mail | Vous envoyer la newsletter |

                    Nous gardons aussi une empreinte de votre adresse IP quand vous envoyez un formulaire public, pour limiter les abus.

                    ## Sur quelle base ?

                    - **Le contrat** pour votre compte, vos réservations et vos évènements.
                    - **Votre accord** pour la newsletter. Chaque envoi contient un lien de désabonnement.
                    - **Notre intérêt légitime** pour la sécurité du site, la modération et les réponses à vos messages.

                    ## Qui voit vos données ?

                    - **L’organisateur** voit le nom et l’e-mail des participants à son évènement.
                    - **Les autres membres** voient votre profil public.
                    - **Notre équipe** accède seulement à ce qui est utile à son travail.
                    - **Nos prestataires techniques**, comme l’hébergeur et le service d’envoi d’e-mails.

                    Nous ne vendons pas vos données.

                    Les polices d’écriture et certaines ressources du site sont chargées depuis Google Fonts et jsDelivr. Ces services reçoivent votre adresse IP quand une page s’affiche.

                    ## Combien de temps ?

                    Nous gardons les données de votre compte tant qu’il existe. Vous pouvez demander sa suppression à tout moment.

                    ## Vos droits

                    Vous pouvez demander à voir, corriger, effacer ou récupérer vos données, et vous opposer à leur utilisation. [Écrivez-nous](/contact) en choisissant le sujet « Mes données personnelles ».

                    Si notre réponse ne vous convient pas, vous pouvez adresser une réclamation à la [CNIL](https://www.cnil.fr).

                    ## Cookies

                    La page [Gestion des cookies](/cookies) détaille les cookies du site.
                    MARKDOWN,
            ],
            'cookies' => [
                'title' => 'Gestion des cookies',
                'description' => 'Les cookies utilisés par le site et comment les supprimer.',
                'content' => <<<'MARKDOWN'
                    ## Pas de publicité, pas de suivi

                    {site} utilise seulement les cookies nécessaires à son fonctionnement et ceux qui retiennent vos choix. Nous n’utilisons aucun cookie publicitaire ni outil de mesure d’audience, c’est pourquoi aucune bannière ne vous demande votre accord.

                    ## Les cookies du site

                    | Nom | À quoi il sert | Durée |
                    | --- | --- | --- |
                    | NEOSESSID | Garder votre connexion et protéger les formulaires | Jusqu’à la fermeture du navigateur |
                    | REMEMBERME | Vous reconnecter si vous cochez « Se souvenir de moi » | 7 jours |
                    | locale | Retenir la langue choisie | 1 an |
                    | period | Retenir votre choix entre ToDay et ToNight | 1 an |
                    | timezone | Afficher les évènements à la bonne heure | 1 an |

                    ## Les supprimer ou les bloquer

                    Vous pouvez supprimer ou bloquer les cookies dans les réglages de votre navigateur. Sans le cookie de session, vous ne pourrez plus vous connecter ni envoyer de formulaire.

                    - [Chrome](https://support.google.com/chrome/answer/95647)
                    - [Firefox](https://support.mozilla.org/fr/kb/effacer-cookies-donnees-site-firefox)
                    - [Safari](https://support.apple.com/fr-fr/guide/safari/sfri11471/mac)
                    - [Edge](https://support.microsoft.com/fr-fr/microsoft-edge)
                    MARKDOWN,
            ],
        ];
    }
}
