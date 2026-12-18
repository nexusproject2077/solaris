<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le supplément indicatif et initialise les seuils et attentes manquants de trois expériences.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE attraction ADD supplement_cents INT DEFAULT 0 NOT NULL');
        // N'écrase aucune valeur positive déjà saisie par le gestionnaire.
        foreach (['vol-pegase' => [120, 35], 'odyssee-nil' => [100, 15], 'bouees-neptune' => [110, 25]] as $slug => [$height, $wait]) {
            $this->addSql('UPDATE attraction SET taille_min = CASE WHEN taille_min IS NULL OR taille_min <= 0 THEN ? ELSE taille_min END, temps_attente = COALESCE(temps_attente, ?) WHERE public_slug = ?', [$height, $wait, $slug]);
        }
        // Remplacement conditionnel : seuls les courts textes initiaux exacts sont enrichis.
        foreach ([
            ['vol-pegase', 'Survole les temples grecs à bord d’un char ailé.', 'Au-dessus des temples de Zeus, un char ailé traverse les nuages et enchaîne les virages.', 'Survolez les temples grecs à bord d’un char ailé.', 'Au-dessus des colonnes de l’Olympe, embarquez à bord d’un char ailé. Le ciel et les temples dessinent le parcours de cette aventure à sensations.'],
            ['odyssee-nil', 'Embarque sur le fleuve sacré et découvre les temples de Râ.', 'Une traversée paisible du fleuve sacré mène aux statues et aux temples du dieu Râ.', 'Embarquez sur le fleuve sacré et traversez les portes des temples de Râ.', 'Embarquez sur le fleuve sacré : au fil de l’eau, les palmiers laissent place aux statues monumentales et aux portes des temples. Une aventure à partager en famille.'],
            ['bouees-neptune', 'Suis le courant en bouée, entre cascades et vestiges romains.', 'Des bouées suivent les rapides entre cascades et ruines romaines, au cœur du royaume marin.', 'Suivez le courant en bouées, entre cascades et vestiges romains.', 'Laissez-vous porter par le courant en bouée, entre rapides, cascades et vestiges antiques. Une parenthèse aquatique au cœur du royaume marin.'],
        ] as [$slug, $oldChild, $newChild, $oldAdult, $newAdult]) {
            $this->addSql('UPDATE attraction SET description_enfant = ? WHERE public_slug = ? AND description_enfant = ?', [$newChild, $slug, $oldChild]);
            $this->addSql('UPDATE attraction SET description_adulte = ? WHERE public_slug = ? AND description_adulte = ?', [$newAdult, $slug, $oldAdult]);
        }
        // Les descriptions enfant d'origine passent à des formulations sans tutoiement.
        foreach ([
            ['hermes', 'Envole-toi sur des chaises volantes autour du pilier du dieu messager.', 'Des chaises volantes autour du pilier du dieu messager.'],
            ['legendes', 'Retrouve les dieux grecs dans un spectacle vivant de costumes, de lumières et d’effets scéniques.', 'Les dieux grecs prennent vie dans un spectacle de costumes et de lumières.'],
            ['colere', 'Dévale de grands toboggans aquatiques et découvre leurs virages et bassins.', 'De grands toboggans aquatiques, leurs virages et leurs bassins.'],
            ['cascades', 'Suis une rivière sauvage à travers les rapides et les cascades.', 'Une rivière sauvage à travers rapides et cascades.'],
            ['amphitrite', 'Rafraîchis-toi en famille dans un bassin inspiré de la déesse de la mer.', 'Une pause rafraîchissante en famille dans le bassin de la déesse de la mer.'],
            ['nymphes', 'Traverse les grottes et les cascades à bord d’une bouée.', 'Des grottes et des cascades à traverser à bord d’une bouée.'],
            ['jugement', 'Monte très haut avant de redescendre dans les profondeurs des Enfers.', 'Une ascension suivie d’une descente dans les profondeurs des Enfers.'],
            ['minotaure', 'Trouve ton chemin dans un labyrinthe rempli de pièges et de surprises.', 'Un labyrinthe rempli de pièges et de surprises.'],
            ['odyssee', 'Vis une aventure mythologique en 4D, entre projections, mouvements et effets de vent.', 'Une aventure mythologique en 4D, entre projections, mouvements et effets de vent.'],
            ['express', 'Embarque dans un petit train qui traverse les paysages du parc.', 'Un petit train à travers les paysages du parc.'],
            ['helios', 'Admire les quatre mondes depuis la grande roue solaire.', 'Les quatre mondes à admirer depuis la grande roue solaire.'],
            ['centaures', 'Découvre de petites montagnes russes à travers une forêt mythologique.', 'De petites montagnes russes à travers une forêt mythologique.'],
            ['carrousel', 'Choisis ton cheval ailé et envole-toi dans les légendes grecques.', 'Des chevaux ailés pour prendre part aux légendes grecques.'],
        ] as [$slug, $oldText, $newText]) {
            $this->addSql('UPDATE attraction SET description_enfant = ? WHERE public_slug = ? AND description_enfant = ?', [$newText, $slug, $oldText]);
        }
    }

    public function down(Schema $schema): void
    {
        // Les seuils initialisés peuvent depuis avoir été édités : ne pas les effacer.
        $this->addSql('ALTER TABLE attraction DROP supplement_cents');
    }
}
