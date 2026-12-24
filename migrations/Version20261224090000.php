<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des colonnes de double authentification (TOTP) sur la table user';
    }

    public function up(Schema $schema): void
    {
        // Migration idempotente : n'échoue pas si une colonne existe déjà.
        $this->addSql('ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_enabled BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_secret VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_backup_codes JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_confirmed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD COLUMN IF NOT EXISTS two_factor_last_step INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE "user" DROP COLUMN IF EXISTS two_factor_last_step');
        $this->addSql('ALTER TABLE "user" DROP COLUMN IF EXISTS two_factor_confirmed_at');
        $this->addSql('ALTER TABLE "user" DROP COLUMN IF EXISTS two_factor_backup_codes');
        $this->addSql('ALTER TABLE "user" DROP COLUMN IF EXISTS two_factor_secret');
        $this->addSql('ALTER TABLE "user" DROP COLUMN IF EXISTS two_factor_enabled');
    }
}
