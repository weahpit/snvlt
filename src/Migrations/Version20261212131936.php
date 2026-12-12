<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212131936 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "user" ADD nom_utilisateur VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD prenoms_utilisateur VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD photo VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD mobile VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD statut BOOLEAN DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD created_by VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "user" DROP nom_utilisateur');
        $this->addSql('ALTER TABLE "user" DROP prenoms_utilisateur');
        $this->addSql('ALTER TABLE "user" DROP photo');
        $this->addSql('ALTER TABLE "user" DROP mobile');
        $this->addSql('ALTER TABLE "user" DROP statut');
        $this->addSql('ALTER TABLE "user" DROP created_at');
        $this->addSql('ALTER TABLE "user" DROP created_by');
    }
}
