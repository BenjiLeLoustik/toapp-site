<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27afff51c7426 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Categories data';
    }

    private const CATEGORIES = [
        ['icon' => 'guitar', 'fr' => ['Concert', 'concert', 'Rock, jazz, rap ou classique : les meilleurs concerts près de chez vous.'], 'en' => ['Concert', 'concert', 'Rock, jazz, rap or classical: the best concerts near you.']],
        ['icon' => 'party-popper', 'fr' => ['Soirée', 'soiree', 'Clubs, bars et fêtes privées pour sortir jusqu’au bout de la nuit.'], 'en' => ['Party', 'party', 'Clubs, bars and private parties to go out all night long.']],
        ['icon' => 'face-grinning', 'fr' => ['Humour', 'humour', 'Stand-up, one-man-shows et scènes ouvertes pour rire entre amis.'], 'en' => ['Comedy', 'comedy', 'Stand-up, solo shows and open mics to laugh with friends.']],
        ['icon' => 'drama', 'fr' => ['Théâtre', 'theatre', 'Pièces classiques, créations contemporaines et improvisation.'], 'en' => ['Theatre', 'theatre', 'Classic plays, contemporary creations and improv.']],
        ['icon' => 'clapperboard', 'fr' => ['Cinéma', 'cinema', 'Avant-premières, ciné-clubs et projections en plein air.'], 'en' => ['Cinema', 'cinema', 'Premieres, film clubs and open-air screenings.']],
        ['icon' => 'frame', 'fr' => ['Exposition', 'exposition', 'Galeries, musées et expositions temporaires à ne pas manquer.'], 'en' => ['Exhibition', 'exhibition', 'Galleries, museums and temporary exhibitions not to be missed.']],
        ['icon' => 'utensils', 'fr' => ['Gastronomie', 'gastronomie', 'Dégustations, food festivals et tables éphémères.'], 'en' => ['Food', 'food', 'Tastings, food festivals and pop-up restaurants.']],
        ['icon' => 'store', 'fr' => ['Marché', 'marche', 'Marchés de créateurs, brocantes et vide-greniers.'], 'en' => ['Market', 'market', 'Makers’ markets, flea markets and car boot sales.']],
        ['icon' => 'dumbbell', 'fr' => ['Sport', 'sport', 'Courses, tournois et séances collectives pour bouger.'], 'en' => ['Sport', 'sport', 'Races, tournaments and group sessions to get moving.']],
        ['icon' => 'palette', 'fr' => ['Atelier', 'atelier', 'Cours créatifs, DIY et ateliers pour apprendre en s’amusant.'], 'en' => ['Workshop', 'workshop', 'Creative classes, DIY and workshops to learn while having fun.']],
        ['icon' => 'baby', 'fr' => ['Famille', 'famille', 'Sorties, spectacles et activités pour petits et grands.'], 'en' => ['Family', 'family', 'Outings, shows and activities for young and old.']],
        ['icon' => 'presentation', 'fr' => ['Conférence', 'conference', 'Talks, tables rondes et rencontres pour apprendre et échanger.'], 'en' => ['Conference', 'conference', 'Talks, panels and meetups to learn and share.']],
    ];

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        foreach (self::CATEGORIES as $position => $category) {
            $this->addSql(sprintf(
                "INSERT INTO `category` (`icon`, `position`, `enabled`, `created_at`) VALUES ('%s', %d, 1, NOW())",
                $category['icon'],
                $position
            ));

            foreach (['fr', 'en'] as $locale) {
                [$name, $slug, $description] = $category[$locale];

                $this->addSql(sprintf(
                    "INSERT INTO `category_translation` (`translatable_id`, `locale`, `name`, `slug`, `description`) SELECT `id`, '%s', %s, '%s', %s FROM `category` WHERE `icon` = '%s'",
                    $locale,
                    $this->quote($name),
                    $slug,
                    $this->quote($description),
                    $category['icon']
                ));
            }
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('DELETE FROM `category`');
    }

    private function quote(string $value): string
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
    }
}
